<?php

namespace App\Support;

use App\Enums\RoleName;

class Workspace
{
    /** @return array{description: string, icon: string} */
    public static function overview(?RoleName $role): array
    {
        return match ($role) {
            RoleName::Tourist => ['description' => 'Plan your next trip with destination guides, practical access notes, and an itinerary you can keep.', 'icon' => 'map'],
            RoleName::BusinessOwner => ['description' => 'Manage your tourism services, upcoming schedules, confirmed orders, and guest feedback in one place.', 'icon' => 'building-storefront'],
            RoleName::DestinationManager => ['description' => 'Keep destination information current, review visitor feedback, and monitor operational capacity.', 'icon' => 'map-pin'],
            RoleName::DataAnalyst => ['description' => 'Explore destination activity and capacity trends, then save or export a clear report.', 'icon' => 'chart-bar-square'],
            RoleName::Lecturer => ['description' => 'Create applied tourism cases, publish scenarios, and keep student reviews moving.', 'icon' => 'academic-cap'],
            RoleName::Student => ['description' => 'Work through tourism scenarios, submit your analysis, and follow feedback from your lecturer.', 'icon' => 'academic-cap'],
            RoleName::SuperAdmin => ['description' => 'Oversee user access, destination assignments, and the system activity record.', 'icon' => 'shield-check'],
            null => ['description' => 'A shared workspace for discovering and managing tourism experiences.', 'icon' => 'sparkles'],
        };
    }

    /** @return list<array{route: string, title: string, icon: string, description: string}> */
    public static function links(?RoleName $role): array
    {
        return match ($role) {
            RoleName::Tourist => [
                self::link('itineraries.index', 'Trip itinerary', 'calendar-days', 'Save destinations and arrange your visit order.'),
                self::link('reservations.index', 'My reservations', 'ticket', 'Review schedules, reservation status, and QR tickets.'),
                self::link('recommendations.index', 'Recommendations', 'sparkles', 'Find destinations that fit your interests.'),
            ],
            RoleName::BusinessOwner => [
                self::link('operations.business.index', 'Business operations', 'building-storefront', 'Manage services, schedules, capacity, and reservations.'),
            ],
            RoleName::DestinationManager => [
                self::link('operations.destinations.index', 'Manage destinations', 'map-pin', 'Update destination details and follow up on visitor feedback.'),
                self::link('capacity.index', 'Capacity monitoring', 'signal', 'Review virtual readings and resolve alerts.'),
            ],
            RoleName::DataAnalyst => [
                self::link('analytics.index', 'Tourism analytics', 'chart-bar-square', 'Compare destination performance and export reports.'),
            ],
            RoleName::Lecturer => [
                self::link('learning.lecturer.index', 'Learning Lab', 'academic-cap', 'Manage case studies, scenarios, and student assessments.'),
            ],
            RoleName::Student => [
                self::link('learning.student.index', 'Learning Lab', 'academic-cap', 'Run simulations, submit analyses, and read feedback.'),
            ],
            RoleName::SuperAdmin => [
                self::link('operations.admin.index', 'Administration', 'shield-check', 'Manage user access and review the audit trail.'),
            ],
            null => [],
        };
    }

    /** @return array{route: string, title: string, icon: string, description: string} */
    private static function link(string $route, string $title, string $icon, string $description): array
    {
        return compact('route', 'title', 'icon', 'description');
    }
}
