/** The technical card of a website, in the order the form and the page show it. */
export const websiteFields = {
    software: ['cms', 'wp_version', 'woo_version', 'theme', 'php_version'],
    hosting: ['hosting_provider', 'hosting_package', 'server', 'server_ip', 'database_name', 'backup_provider'],
    delivery: ['cdn_provider', 'ssl_provider', 'smtp_provider', 'analytics_id', 'search_console'],
} as const;

export type WebsiteField = (typeof websiteFields)[keyof typeof websiteFields][number];
