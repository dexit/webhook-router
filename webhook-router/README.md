# Webhook Router for WordPress

A comprehensive WordPress plugin that receives webhooks from external services, routes them to WordPress actions/filters, and forwards them to external URLs with full logging, queue management, and CORS proxy support.

## Features

- ✅ **Webhook Receiver** - REST API endpoint for receiving webhooks
- ✅ **HMAC Signature Verification** - Secure webhook authentication
- ✅ **External URL Forwarding** - Forward webhooks to any external URL
- ✅ **CORS Proxy Support** - Optional proxy for cross-origin requests
- ✅ **Queue System** - Reliable async processing with Action Scheduler
- ✅ **Comprehensive Logging** - Track all webhook activity with request/response data
- ✅ **Admin UI** - Full WordPress admin interface with list tables
- ✅ **CRUD Operations** - Create, read, update, delete webhooks
- ✅ **Bulk Actions** - Delete, activate, deactivate multiple webhooks
- ✅ **WP-CLI Commands** - Manage webhooks from command line
- ✅ **Rate Limiting** - Prevent abuse with configurable limits
- ✅ **Caching** - Performance optimization with transients
- ✅ **Security** - Input validation, output sanitization, CSRF protection

## Requirements

- PHP 7.4 or higher (8.0+ recommended)
- WordPress 6.0 or higher
- Composer (for development)

## Installation

### From Source

1. Clone this repository into your WordPress plugins directory:
```bash
cd wp-content/plugins
git clone https://github.com/your-repo/webhook-router.git
```

2. Install dependencies:
```bash
cd webhook-router
composer install --no-dev
```

3. Activate the plugin:
```bash
wp plugin activate webhook-router
```

Or activate via WordPress admin: **Plugins → Installed Plugins → Webhook Router → Activate**

## Usage

### Creating a Webhook

#### Via Admin UI
1. Go to **Webhooks → Add New** in WordPress admin
2. Fill in the webhook details:
   - **Name**: Descriptive name for your webhook
   - **Endpoint**: URL slug (e.g., `github`, `stripe`)
   - **Secret**: Secret key for HMAC verification
   - **Event Types**: Comma-separated list of event types
   - **Forward To URL**: (Optional) External URL to forward webhooks to
   - **Enable CORS Proxy**: Check if forwarding URL requires CORS bypass
3. Click **Save Webhook**

#### Via WP-CLI
```bash
wp webhook-router create \
  --name="GitHub Webhook" \
  --endpoint="github" \
  --secret="your-secret-key" \
  --event_types="push,pull_request" \
  --forward_to_url="https://example.com/webhook"
```

### Webhook URL

Once created, your webhook will be available at:
```
https://yoursite.com/wp-json/webhook-router/v1/receive/{endpoint}
```

Example:
```
https://yoursite.com/wp-json/webhook-router/v1/receive/github
```

### Sending Webhooks

Send a POST request with JSON payload:

```bash
curl -X POST https://yoursite.com/wp-json/webhook-router/v1/receive/github \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Signature: sha256=your-hmac-signature" \
  -d '{
    "event_type": "push",
    "data": {
      "repository": "my-repo",
      "branch": "main"
    }
  }'
```

### Handling Webhooks in Your Theme/Plugin

Listen to WordPress actions:

```php
// Listen to all webhooks
add_action('webhook_router_received', function($webhook_id, $data) {
    error_log('Webhook received: ' . print_r($data, true));
}, 10, 2);

// Listen to specific event types
add_action('webhook_router_event_push', function($data, $webhook_id) {
    // Handle GitHub push event
    $repo = $data['repository'] ?? '';
    $branch = $data['branch'] ?? '';
    error_log("Push to {$repo} on {$branch}");
}, 10, 2);
```

### Webhook Forwarding

When a webhook is configured with a **Forward To URL**, it will automatically forward the payload to that URL:

1. Webhook received at REST API endpoint
2. Signature verified
3. Queued for processing
4. WordPress actions fired
5. **Forwarded to external URL** (if configured)
6. All data logged to database

**CORS Proxy**: Enable if the target URL requires CORS bypass. The default proxy is `corsproxy.io` but can be customized:

```php
add_filter('webhook_router_cors_proxy_url', function($proxy_url) {
    return 'https://your-cors-proxy.com/?url=';
});
```

## WP-CLI Commands

### Webhook Management

```bash
# List all webhooks
wp webhook-router list

# Create webhook
wp webhook-router create --name="Test" --endpoint="test" --secret="abc123"

# Get webhook details
wp webhook-router get 1

# Update webhook
wp webhook-router update 1 --status=inactive

# Delete webhook
wp webhook-router delete 1

# Generate secret key
wp webhook-router generate-secret
```

### Logs Management

```bash
# View recent logs
wp webhook-router logs

# View logs for specific webhook
wp webhook-router logs --webhook=1

# View failed logs
wp webhook-router logs --status=failed

# Clear old logs (older than 30 days)
wp webhook-router logs --clear --days=30

# Retry failed webhook
wp webhook-router retry 123
```

### Queue Management

```bash
# Show queue status
wp webhook-router queue status

# Process queue manually
wp webhook-router queue process

# Clear queue
wp webhook-router queue clear
```

### Testing

```bash
# Test webhook forwarding
wp webhook-router test 1

# Verify signature
wp webhook-router verify \
  --payload='{"event":"test"}' \
  --signature="sha256=abc..." \
  --secret="your-secret"
```

### Maintenance

```bash
# Clear all caches
wp webhook-router cache clear

# Run database migrations
wp webhook-router db migrate

# Show statistics
wp webhook-router stats
```

## Configuration

### Plugin Settings

Available in **Webhooks → Settings**:

- **Rate Limiting**: Enable/disable and set request limits
- **Retry Attempts**: Number of retries for failed webhooks
- **Log Retention**: Days to keep logs (default: 30)
- **Debug Mode**: Enable detailed logging
- **Email Notifications**: Alert admin on failures
- **Signature Verification**: Require HMAC signatures
- **Forwarding**: Enable/disable webhook forwarding
- **CORS Proxy**: Enable CORS proxy for forwarding

### WordPress Filters

Customize behavior with filters:

```php
// Modify webhook data before processing
add_filter('webhook_router_process_data', function($data, $webhook_id) {
    // Transform data
    return $data;
}, 10, 2);

// Customize rate limit
add_filter('webhook_router_rate_limit', function($limit, $webhook_id) {
    return 200; // Increase to 200 requests per hour
}, 10, 2);

// Customize forwarding headers
add_filter('webhook_router_forward_headers', function($headers) {
    $headers['X-Custom-Header'] = 'value';
    return $headers;
});

// Block specific hosts from forwarding
add_filter('webhook_router_blocked_hosts', function($blocked) {
    $blocked[] = 'internal.example.com';
    return $blocked;
});

// Customize CORS proxy
add_filter('webhook_router_cors_proxy_url', function($proxy_url) {
    return 'https://your-proxy.com/?';
});
```

## Database Schema

### Tables

**`wp_webhook_router_webhooks`** - Webhook configurations
- Stores webhook settings, endpoints, secrets, forwarding URLs

**`wp_webhook_router_logs`** - Processing history
- Tracks all webhook activity with full request/response data
- Includes forwarding status and response

**`wp_webhook_router_queue`** - Queue items (optional)
- Used if not relying solely on Action Scheduler

## Security

### Best Practices

1. **Always use HTTPS** for webhook endpoints
2. **Enable signature verification** (HMAC-SHA256)
3. **Use strong secrets** (generated via WP-CLI or admin UI)
4. **Enable rate limiting** to prevent abuse
5. **Whitelist IP addresses** if possible
6. **Review logs regularly** for suspicious activity
7. **Keep WordPress and plugins updated**

### HMAC Signature Verification

Generate signature (example in Node.js):
```javascript
const crypto = require('crypto');

const payload = JSON.stringify({ event: 'test' });
const secret = 'your-secret-key';
const signature = crypto
  .createHmac('sha256', secret)
  .update(payload)
  .digest('base64');

console.log('sha256=' + signature);
```

## Development

### Setup

```bash
# Clone repository
git clone https://github.com/your-repo/webhook-router.git
cd webhook-router

# Install dependencies (including dev)
composer install

# Run tests
composer test
```

### Project Structure

```
webhook-router/
├── src/
│   ├── Admin/           # Admin UI classes
│   ├── API/             # REST API & security
│   ├── Cache/           # Caching layer
│   ├── CLI/             # WP-CLI commands
│   ├── Database/        # Schema & repositories
│   ├── Queue/           # Queue processor
│   └── Helpers/         # Utility classes
├── assets/              # CSS/JS files
├── languages/           # i18n files
├── vendor/              # Composer dependencies
├── webhook-router.php   # Main plugin file
└── uninstall.php        # Cleanup script
```

## Changelog

### Version 1.0.0 (2025-12-10)
- ✅ Initial release
- ✅ Webhook receiver with REST API
- ✅ HMAC signature verification
- ✅ External URL forwarding with CORS proxy
- ✅ Action Scheduler integration
- ✅ Comprehensive logging
- ✅ Admin UI with list tables
- ✅ WP-CLI commands
- ✅ Rate limiting
- ✅ Caching with transients

## Support

- **Documentation**: See `.cld/docs/` folder
- **Issues**: [GitHub Issues](https://github.com/your-repo/webhook-router/issues)
- **Forum**: [WordPress Support Forum](https://wordpress.org/support/plugin/webhook-router)

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a Pull Request

## License

GPL v2 or later. See [LICENSE](LICENSE) for details.

## Credits

- Built with [Action Scheduler](https://actionscheduler.org/)
- Uses WordPress Coding Standards
- Follows PSR-4 autoloading

---

**Made with ❤️ for the WordPress community**
