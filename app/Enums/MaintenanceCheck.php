<?php

namespace App\Enums;

/** The checklist of a maintenance visit. */
enum MaintenanceCheck: string
{
    case BackupCreated = 'backup_created';
    case WordPressUpdated = 'wp_updated';
    case WooCommerceUpdated = 'woo_updated';
    case PluginsUpdated = 'plugins_updated';
    case ThemeUpdated = 'theme_updated';
    case DatabaseOptimized = 'db_optimized';
    case SecurityScan = 'security_scan';
    case MalwareScan = 'malware_scan';
    case BrokenLinksChecked = 'broken_links_checked';
    case FormsTested = 'forms_tested';
    case CheckoutTested = 'checkout_tested';
    case CacheCleared = 'cache_cleared';
    case PerformanceChecked = 'performance_checked';
    case SslChecked = 'ssl_checked';
    case UptimeChecked = 'uptime_checked';
    case Other = 'other';
}
