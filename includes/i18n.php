<?php
/**
 * English / Malayalam (EN/ML) Lightweight UI Internationalization
 */
declare(strict_types=1);

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ml'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    setcookie('sh_lang', $_GET['lang'], time() + 86400 * 30, '/');
}

function current_lang(): string
{
    return $_SESSION['lang'] ?? ($_COOKIE['sh_lang'] ?? 'en');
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
        'ml' => [
            'nav_home' => 'ഹോം',
            'nav_browse' => 'വീടുകൾ',
            'nav_compare' => 'താരതമ്യം',
            'nav_services' => 'സേവനങ്ങൾ',
            'nav_calc' => 'കാൽക്കുലേറ്റർ & AI',
            'nav_about' => 'വിവരങ്ങൾ',
            'nav_contact' => 'ബന്ധപ്പെടുക',
            'hero_badge' => 'ആധുനിക ഭവനങ്ങൾ • മികച്ച ജീവിതം',
            'hero_title_1' => 'നിങ്ങളുടെ',
            'hero_title_2' => 'സ്വപ്നഭവനം കണ്ടെത്തൂ',
            'hero_sub' => 'KSEB ഡ്യൂപ്ലിക്കേറ്റ് സുരക്ഷ, ലൈവ് ലഭ്യത, ഡിജിറ്റൽ കരാറുകൾ, AI വാടക നിർദ്ദേശങ്ങൾ എന്നിവയോടെ കേരളത്തിലെ വിശ്വസ്തമായ വാടക വീടുകൾ.',
            'btn_explore' => 'വീടുകൾ കാണുക',
            'btn_book_tour' => 'സന്ദർശനം ബുക്ക് ചെയ്യുക',
            'btn_search' => 'തിരയുക',
            'ai_search_ph' => 'AI-യോട് ചോദിക്കൂ: ഉദാ. "2BHK family house near Kakkanad under 20k"',
            'ai_search_btn' => 'AI തിരയൽ',
            'popular_props' => 'പ്രമുഖ പ്രോപ്പർട്ടികൾ',
            'view_all' => 'എല്ലാം കാണുക',
            'view_details' => 'വിശദാംശങ്ങൾ',
            'sign_in' => 'ലോഗിൻ',
            'get_started' => 'രജിസ്റ്റർ',
            'owner_hub' => 'ഉടമ പോർട്ടൽ',
            'tenant_hub' => 'വാടകക്കാരൻ പോർട്ടൽ',
            'admin_panel' => 'അഡ്മിൻ പാനൽ',
        ],
    ];

    $lang = current_lang();
    return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
}

