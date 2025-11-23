# CCET Student Vault

A full-stack web application for managing and sharing college study materials.

## í³ Project Structure

```
ccet-vault/
â”œâ”€â”€ docker-compose.yml
â”œâ”€â”€ .env
â”œâ”€â”€ db/init.sql
â”œâ”€â”€ php/
â”‚   â”œâ”€â”€ Dockerfile
â”‚   â”œâ”€â”€ apache.conf
â”‚   â””â”€â”€ php.ini
â””â”€â”€ app/
    â”œâ”€â”€ uploads/
    â”œâ”€â”€ lib/         (PHP backend classes)
    â””â”€â”€ public/
        â”œâ”€â”€ index.html
        â”œâ”€â”€ admin-login.html
        â”œâ”€â”€ admin-dashboard.html
        â”œâ”€â”€ css/style.css
        â”œâ”€â”€ js/{app.js, admin.js}
        â””â”€â”€ api/router.php
```

## í´§ Features

- **Public Access**: Browse, search, filter, and download approved files
- **Admin Panel**: OTP-based secure login
- **File Management**: Upload files (PDF, Word, PowerPoint, images)
- **Subject Management**: Organize by branch, year, semester
- **Audit Logging**: Track all admin actions
- **Responsive Design**: Works on desktop and mobile

## í» ï¸ Tech Stack

- **Frontend**: HTML5, CSS3, Vanilla JavaScript
- **Backend**: PHP 8.2, PDO
- **Database**: PostgreSQL 15
- **Infrastructure**: Docker, Docker Compose

## í³ Adding Admin Users

Edit `db/init.sql` before first run:

```sql
INSERT INTO admin_users (email, name) VALUES
('your-email@ccet.ac.in', 'Your Name'),
('another-admin@ccet.ac.in', 'Another Admin');
```

Or add via database:

```bash
docker exec -it ccet_postgres psql -U ccet_admin -d ccet_vault
```

```sql
INSERT INTO admin_users (email, name) 
VALUES ('newemail@ccet.ac.in', 'New Admin');
```

## í´’ Security Notes

1. **Change default passwords** in `.env` for production
2. **Configure HTTPS** in production (use reverse proxy like Nginx)
3. **Set secure cookies** by changing `APP_ENV=production`
4. **Configure SMTP** for production OTP emails
5. **Regular backups** of PostgreSQL database

## í·ª Testing

1. Start containers: `docker-compose up`
2. Visit `http://localhost:8080`
3. Test public browsing (no files initially)
4. Login as admin at `/admin-login.html`
5. Use email: `admin@ccet.ac.in`
6. OTP will display on screen (dev mode)
7. Upload test files
8. Verify they appear on public page

## í°› Troubleshooting

**Database connection fails:**
```bash
docker-compose down -v
docker-compose up --build
```

**Permission issues with uploads:**
```bash
chmod -R 777 app/uploads
```

**View logs:**
```bash
docker-compose logs web
docker-compose logs db
```

## í³¦ Production Deployment

1. Update `.env` with production values
2. Set `APP_ENV=production`
3. Configure real SMTP credentials
4. Use strong passwords
5. Set up SSL/TLS (use Nginx reverse proxy)
6. Enable firewall rules
7. Set up database backups
8. Monitor logs

## í³„ License

MIT License - Educational purposes

## í±¥ Support

For issues, check logs or rebuild containers.
