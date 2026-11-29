<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * StatisticsService - Tổng hợp số liệu hoạt động quảng bá sự kiện, lượt đăng ký và điểm danh thực tế
 */
class StatisticsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getCommunityStats(): array
    {
        $totalVolunteers = (int)$this->db->query(
            "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'volunteer' AND u.status = 'Active'"
        )->fetchColumn();

        $totalEvents = (int)$this->db->query(
            "SELECT COUNT(*) FROM events WHERE status IN ('Published', 'Ongoing', 'Completed')"
        )->fetchColumn();

        $totalParticipations = (int)$this->db->query(
            "SELECT COUNT(*) FROM registrations WHERE status = 'Attended'"
        )->fetchColumn();

        $totalOrganizations = (int)$this->db->query(
            "SELECT COUNT(*) FROM organizations WHERE verification_status = 'Verified' AND status = 'Active'"
        )->fetchColumn();

        $totalBloodAppointments = (int)$this->db->query(
            "SELECT COUNT(*) FROM blood_donation_appointments WHERE status != 'Cancelled'"
        )->fetchColumn();

        return [
            'total_volunteers' => $totalVolunteers,
            'total_events' => $totalEvents,
            'total_participations' => $totalParticipations,
            'total_organizations' => $totalOrganizations,
            'total_blood_appointments' => $totalBloodAppointments,
        ];
    }

    /**
     * Bảng ghi nhận Tình nguyện viên tích cực (dựa trên số hoạt động đã điểm danh tham gia thực tế)
     */
    public function getTopVolunteers(string $period = 'all', int $limit = 10): array
    {
        $dateFilter = '';
        $params = [];

        if ($period === 'month') {
            $dateFilter = " AND e.start_time >= :start_date";
            $params['start_date'] = date('Y-m-01 00:00:00');
        } elseif ($period === 'year') {
            $dateFilter = " AND e.start_time >= :start_date";
            $params['start_date'] = date('Y-01-01 00:00:00');
        }

        $sql = "SELECT u.id, u.full_name, u.avatar, u.address, u.blood_type,
                       COUNT(DISTINCT r.event_id) AS events_attended,
                       (SELECT COUNT(*) FROM blood_donation_appointments bda WHERE bda.user_id = u.id AND bda.status = 'Completed') AS blood_donations_count
                FROM users u
                INNER JOIN roles ro ON ro.id = u.role_id
                INNER JOIN registrations r ON r.user_id = u.id AND r.status = 'Attended'
                INNER JOIN events e ON e.id = r.event_id {$dateFilter}
                WHERE ro.slug = 'volunteer' AND u.status = 'Active'
                GROUP BY u.id, u.full_name, u.avatar, u.address, u.blood_type
                HAVING COUNT(DISTINCT r.event_id) > 0
                ORDER BY events_attended DESC, blood_donations_count DESC, u.id ASC
                LIMIT " . (int)$limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getTopOrganizations(int $limit = 6): array
    {
        return $this->db->query(
            "SELECT o.id, o.name, o.slug, o.logo, o.address, o.verification_status,
                    COUNT(DISTINCT e.id) AS total_events,
                    COUNT(DISTINCT CASE WHEN r.status IN ('Confirmed', 'Attended') THEN r.id END) AS total_participants,
                    COUNT(DISTINCT CASE WHEN r.status = 'Attended' THEN r.id END) AS total_attended,
                    COALESCE((
                        SELECT AVG(rv.rating)
                        FROM reviews rv
                        WHERE rv.organization_id = o.id AND rv.status = 'Visible'
                    ), 5.0) AS avg_rating
             FROM organizations o
             LEFT JOIN events e ON e.organization_id = o.id AND e.status IN ('Published', 'Ongoing', 'Completed')
             LEFT JOIN registrations r ON r.event_id = e.id
             WHERE o.status = 'Active'
             GROUP BY o.id, o.name, o.slug, o.logo, o.address, o.verification_status
             ORDER BY total_events DESC, total_attended DESC, total_participants DESC
             LIMIT " . (int)$limit
        )->fetchAll();
    }

    public function getVolunteerDashboardStats(int $userId): array
    {
        $stmtEvents = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE user_id = :uid AND status = 'Attended'"
        );
        $stmtEvents->execute(['uid' => $userId]);
        $attendedEvents = (int)$stmtEvents->fetchColumn();

        $stmtUpcoming = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations r INNER JOIN events e ON e.id = r.event_id
             WHERE r.user_id = :uid AND r.status IN ('Confirmed', 'Waitlisted')
               AND e.status IN ('Published', 'Ongoing') AND e.end_time >= :now"
        );
        $stmtUpcoming->execute(['uid' => $userId, 'now' => date('Y-m-d H:i:s')]);
        $upcomingEvents = (int)$stmtUpcoming->fetchColumn();

        $stmtActive = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE user_id = :uid AND status IN ('Confirmed', 'Pending')"
        );
        $stmtActive->execute(['uid' => $userId]);
        $activeRegistrations = (int)$stmtActive->fetchColumn();

        $stmtWaitlist = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations WHERE user_id = :uid AND status = 'Waitlisted'"
        );
        $stmtWaitlist->execute(['uid' => $userId]);
        $waitlistedCount = (int)$stmtWaitlist->fetchColumn();

        $stmtBlood = $this->db->prepare(
            "SELECT COUNT(*) FROM blood_donation_appointments WHERE user_id = :uid AND status = 'Completed'"
        );
        $stmtBlood->execute(['uid' => $userId]);
        $bloodDonationsCount = (int)$stmtBlood->fetchColumn();

        // Monthly chart data: số hoạt động đã điểm danh tham gia (Tháng 06 - 12/2026)
        $months = ['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'];
        $monthlyEvents = array_fill_keys($months, 0);

        $stmtRows = $this->db->prepare(
            "SELECT e.start_time
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             WHERE r.user_id = :uid AND r.status = 'Attended'"
        );
        $stmtRows->execute(['uid' => $userId]);
        foreach ($stmtRows->fetchAll() as $row) {
            $ym = substr((string)$row['start_time'], 0, 7);
            if (isset($monthlyEvents[$ym])) {
                $monthlyEvents[$ym]++;
            }
        }

        return [
            'attended_events' => $attendedEvents,
            'upcoming_events' => $upcomingEvents,
            'active_registrations' => $activeRegistrations,
            'waitlisted_count' => $waitlistedCount,
            'blood_donations_count' => $bloodDonationsCount,
            'badge' => volunteer_rank_badge($attendedEvents),
            'chart_labels' => ['Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
            'chart_values' => array_values($monthlyEvents),
        ];
    }

    public function getOrganizerDashboardStats(int $orgId): array
    {
        $stmtTotalEv = $this->db->prepare("SELECT COUNT(*) FROM events WHERE organization_id = :oid");
        $stmtTotalEv->execute(['oid' => $orgId]);
        $totalEvents = (int)$stmtTotalEv->fetchColumn();

        $stmtActiveEv = $this->db->prepare(
            "SELECT COUNT(*) FROM events WHERE organization_id = :oid AND status IN ('Published', 'Ongoing') AND end_time >= :now"
        );
        $stmtActiveEv->execute(['oid' => $orgId, 'now' => date('Y-m-d H:i:s')]);
        $activeEvents = (int)$stmtActiveEv->fetchColumn();

        $stmtReg = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations r INNER JOIN events e ON e.id = r.event_id
             WHERE e.organization_id = :oid AND r.status != 'Cancelled'"
        );
        $stmtReg->execute(['oid' => $orgId]);
        $totalRegistrations = (int)$stmtReg->fetchColumn();

        $stmtAttended = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations r INNER JOIN events e ON e.id = r.event_id
             WHERE e.organization_id = :oid AND r.status = 'Attended'"
        );
        $stmtAttended->execute(['oid' => $orgId]);
        $totalAttended = (int)$stmtAttended->fetchColumn();

        $stmtAbsent = $this->db->prepare(
            "SELECT COUNT(*) FROM registrations r INNER JOIN events e ON e.id = r.event_id
             WHERE e.organization_id = :oid AND r.status = 'Absent'"
        );
        $stmtAbsent->execute(['oid' => $orgId]);
        $totalAbsent = (int)$stmtAbsent->fetchColumn();

        return [
            'total_events' => $totalEvents,
            'active_events' => $activeEvents,
            'total_registrations' => $totalRegistrations,
            'total_attended' => $totalAttended,
            'total_absent' => $totalAbsent,
        ];
    }

    public function getAdminDashboardStats(): array
    {
        $totalUsers = (int)$this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $totalVolunteers = (int)$this->db->query(
            "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = 'volunteer'"
        )->fetchColumn();
        $totalOrganizations = (int)$this->db->query("SELECT COUNT(*) FROM organizations")->fetchColumn();
        $totalEvents = (int)$this->db->query("SELECT COUNT(*) FROM events")->fetchColumn();
        $totalRegistrations = (int)$this->db->query("SELECT COUNT(*) FROM registrations WHERE status != 'Cancelled'")->fetchColumn();
        $totalAttended = (int)$this->db->query("SELECT COUNT(*) FROM registrations WHERE status = 'Attended'")->fetchColumn();
        $pendingEvents = (int)$this->db->query("SELECT COUNT(*) FROM events WHERE status = 'Pending'")->fetchColumn();
        $pendingOrganizations = (int)$this->db->query(
            "SELECT COUNT(*) FROM organizations WHERE verification_status = 'Pending'"
        )->fetchColumn();

        // Monthly Chart Data (07/2026 - 12/2026)
        $months = ['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'];
        $eventsByMonth = array_fill_keys($months, 0);
        $participationsByMonth = array_fill_keys($months, 0);
        $attendedByMonth = array_fill_keys($months, 0);

        foreach ($this->db->query("SELECT start_time FROM events")->fetchAll() as $ev) {
            $ym = substr((string)$ev['start_time'], 0, 7);
            if (isset($eventsByMonth[$ym])) {
                $eventsByMonth[$ym]++;
            }
        }

        foreach ($this->db->query(
            "SELECT r.status, e.start_time FROM registrations r INNER JOIN events e ON e.id = r.event_id WHERE r.status IN ('Confirmed','Attended')"
        )->fetchAll() as $reg) {
            $ym = substr((string)$reg['start_time'], 0, 7);
            if (isset($participationsByMonth[$ym])) {
                $participationsByMonth[$ym]++;
            }
            if ($reg['status'] === 'Attended' && isset($attendedByMonth[$ym])) {
                $attendedByMonth[$ym]++;
            }
        }

        $categoryDistribution = $this->db->query(
            "SELECT c.name, c.color_badge, COUNT(e.id) AS event_count
             FROM event_categories c
             LEFT JOIN events e ON e.category_id = c.id
             GROUP BY c.id, c.name, c.color_badge
             ORDER BY c.display_order ASC"
        )->fetchAll();

        return [
            'kpis' => [
                'total_users' => $totalUsers,
                'total_volunteers' => $totalVolunteers,
                'total_organizations' => $totalOrganizations,
                'total_events' => $totalEvents,
                'total_registrations' => $totalRegistrations,
                'total_attended' => $totalAttended,
                'pending_events' => $pendingEvents,
                'pending_organizations' => $pendingOrganizations,
            ],
            'charts' => [
                'month_labels' => ['Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'],
                'events_by_month' => array_values($eventsByMonth),
                'participations_by_month' => array_values($participationsByMonth),
                'attended_by_month' => array_values($attendedByMonth),
                'categories' => $categoryDistribution,
            ],
            'top_volunteers' => $this->getTopVolunteers('all', 5),
            'top_organizations' => $this->getTopOrganizations(5),
        ];
    }
}
