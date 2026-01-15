# Docker Deployment Guide for ProdaxSys

This guide explains how to deploy the ProdaxSys application using Docker.

## Prerequisites

- Docker Engine 20.10+ installed
- Docker Compose 2.0+ installed
- At least 4GB RAM available
- Ports 8080, 3306, and 8081 available

## Quick Start

### 1. Environment Setup

Copy the Docker environment file and configure it:

```bash
cp .env.docker .env
```

Edit `.env` and update the following:
- `DB_PASSWORD`: Set a strong password for MySQL
- `app.baseURL`: Set your domain or IP address
- Email settings (if using email features)

### 2. Build and Start Containers

```bash
# Build and start all services
docker-compose up -d --build

# Check if containers are running
docker-compose ps
```

### 3. Initialize Database

The database will be automatically initialized from `prodaxsys.sql` on first run.

To manually import:
```bash
docker-compose exec db mysql -u root -p prodaxsys < prodaxsys.sql
```

### 4. Access the Application

- **Application**: http://localhost:8080
- **phpMyAdmin**: http://localhost:8081 (username: root, password: from .env)

## Docker Commands Reference

### Starting/Stopping Services

```bash
# Start services
docker-compose up -d

# Stop services
docker-compose down

# Restart services
docker-compose restart

# View logs
docker-compose logs -f

# View logs for specific service
docker-compose logs -f app
```

### Database Management

```bash
# Access MySQL CLI
docker-compose exec db mysql -u root -p

# Backup database
docker-compose exec db mysqldump -u root -p prodaxsys > backup.sql

# Restore database
docker-compose exec -T db mysql -u root -p prodaxsys < backup.sql

# View MySQL logs
docker-compose logs db
```

### Application Debugging

```bash
# Access application container shell
docker-compose exec app bash

# View application logs
docker-compose exec app tail -f /var/log/apache2/error.log

# Clear CodeIgniter cache
docker-compose exec app rm -rf writable/cache/*

# Run Composer commands
docker-compose exec app composer install
docker-compose exec app composer update
```

### File Permissions

If you encounter permission issues:

```bash
# Fix writable directory permissions
docker-compose exec app chown -R www-data:www-data /var/www/html/writable
docker-compose exec app chmod -R 777 /var/www/html/writable

# Fix uploads directory permissions
docker-compose exec app chown -R www-data:www-data /var/www/html/public/uploads
docker-compose exec app chmod -R 777 /var/www/html/public/uploads
```

## Production Deployment

### 1. Security Hardening

Before deploying to production:

1. Update `.env`:
   ```
   CI_ENVIRONMENT=production
   CI_DEBUG=false
   app.debug=false
   ```

2. Change default passwords in `.env`:
   ```
   DB_PASSWORD=<strong-password>
   ```

3. Enable CSRF protection:
   ```
   app.CSRFProtection=true
   ```

4. Use HTTPS (configure reverse proxy like Nginx):
   ```
   app.forceGlobalSecureRequests=true
   ```

### 2. Configure Reverse Proxy (Nginx)

Create `nginx.conf` for production:

```nginx
server {
    listen 80;
    server_name yourdomain.com;

    location / {
        proxy_pass http://localhost:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### 3. SSL Configuration

Use Let's Encrypt with Certbot:

```bash
sudo certbot --nginx -d yourdomain.com
```

### 4. Resource Limits

Add resource limits to `docker-compose.yml`:

```yaml
services:
  app:
    deploy:
      resources:
        limits:
          cpus: '2'
          memory: 2G
        reservations:
          cpus: '1'
          memory: 1G
```

### 5. Automated Backups

Create a backup script `backup.sh`:

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
docker-compose exec -T db mysqldump -u root -p${DB_PASSWORD} prodaxsys > backup_${DATE}.sql
gzip backup_${DATE}.sql
```

Set up cron job:
```bash
0 2 * * * /path/to/backup.sh
```

## Monitoring

### Health Checks

```bash
# Check container health
docker-compose ps

# Check resource usage
docker stats

# View detailed container info
docker inspect prodaxsys_app
```

### Application Logs

```bash
# Real-time logs
docker-compose logs -f app

# Apache access logs
docker-compose exec app tail -f /var/log/apache2/access.log

# Apache error logs
docker-compose exec app tail -f /var/log/apache2/error.log

# CodeIgniter logs
docker-compose exec app tail -f writable/logs/*.log
```

## Troubleshooting

### Database Connection Issues

```bash
# Check database is running
docker-compose ps db

# Test database connection
docker-compose exec app php spark db:table

# Check database logs
docker-compose logs db
```

### Permission Errors

```bash
# Fix all permissions
docker-compose exec app chown -R www-data:www-data /var/www/html
docker-compose exec app chmod -R 755 /var/www/html
docker-compose exec app chmod -R 777 /var/www/html/writable
```

### Port Conflicts

If ports are already in use, edit `docker-compose.yml`:

```yaml
services:
  app:
    ports:
      - "9080:80"  # Change from 8080 to 9080
```

### Container Won't Start

```bash
# View detailed logs
docker-compose logs app

# Check for configuration errors
docker-compose config

# Rebuild container
docker-compose up -d --build --force-recreate app
```

## Scaling

To run multiple application instances:

```bash
# Scale to 3 instances
docker-compose up -d --scale app=3

# Use a load balancer (nginx) in front
```

## Cleanup

### Remove Containers and Networks

```bash
# Stop and remove containers
docker-compose down

# Remove containers, networks, and volumes
docker-compose down -v

# Remove all unused Docker resources
docker system prune -a
```

### Free Up Space

```bash
# Remove unused images
docker image prune -a

# Remove unused volumes
docker volume prune

# Check disk usage
docker system df
```

## Support

For issues or questions:
- Check container logs: `docker-compose logs`
- Verify environment variables: `docker-compose config`
- Restart services: `docker-compose restart`

## Notes

- Database data is persisted in Docker volume `mysql-data`
- Uploads are stored in `public/uploads` (mounted as volume)
- First startup may take 2-3 minutes for database initialization
- Default MySQL port 3306 is exposed for external tools
- phpMyAdmin is accessible at http://localhost:8081
