<?php
/**
 * English UI Strings
 */
declare(strict_types=1);

function current_lang(): string
{
    return 'en';
}

function t(string $key): string
{
    static $dict = [
        'en' => [
            'nav_home' => 'Home',
            'nav_browse' => 'Properties',
            'nav_compare' => 'Compare',
            'nav_services' => 'Services',
            'nav_calc' => 'Calculators & AI',
            'nav_about' => 'About',
            'nav_contact' => 'Contact',
            'hero_badge' => 'Modern Homes • Better Lives',
            'hero_title_1' => 'Find Your',
            'hero_title_2' => 'Happy Place',
            'hero_sub' => 'Discover verified residential rentals across Kerala with KSEB duplicate protection, 4-stage live availability, digital e-agreements, and AI fair rent intelligence.',
            'btn_explore' => 'Explore Properties',
            'btn_book_tour' => 'Schedule Visit',
            'btn_search' => 'Search',
            'ai_search_ph' => 'Ask AI: e.g., "2BHK family house near Kakkanad under 20k with well water"',
            'ai_search_btn' => 'AI Search',
            'popular_props' => 'Popular Properties',
            'view_all' => 'View All Properties',
            'view_details' => 'View Details',
            'sign_in' => 'Sign In',
            'get_started' => 'Get Started',
            'owner_hub' => 'Owner Hub',
            'tenant_hub' => 'Tenant Hub',
            'admin_panel' => 'Admin Panel',
        ],
    ];

    return $dict['en'][$key] ?? $key;
}

