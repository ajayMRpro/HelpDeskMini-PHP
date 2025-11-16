# HelpDeskMini

A minimal helpdesk ticketing system built with PHP and MySQL.

## Requirements

- XAMPP (includes Apache, MySQL, and PHP)
- Web browser

## Quick Start Guide

1. **Install XAMPP**
   - Download and install XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
   - Make sure Apache and MySQL services are running in XAMPP Control Panel

2. **Set Up the Application**
   - Clone or copy this repository to `C:\xampp\htdocs\HelpDeskMini`
   - Make sure all files are in the correct directory structure:
     ```
     HelpDeskMini/
     ├── public/
     │   ├── addTicket.html
     │   ├── index.html
     │   ├── script.js
     │   ├── style.css
     │   └── viewTicket.html
     ├── routes/
     │   └── ticketRoutes.js
     ├── database.sql
     ├── dbConnect.php
     ├── index.php
     ├── add_ticket.php
     ├── view_ticket.php
     └── init.php
     ```

3. **Initialize the Database**
   - Open your web browser and navigate to:
     ```
     http://localhost/HelpDeskMini/init.php
     ```
   - This will create the database and necessary tables automatically

4. **Access the Application**
   - Open your web browser and go to:
     ```
     http://localhost/HelpDeskMini/
     ```
   - You should see the HelpDesk dashboard

## Features

- Create and manage support tickets
- Track ticket status (Open, In Progress, Closed)
- Priority levels (Low, Medium, High, Critical)
- SLA tracking and monitoring
- Comment system on tickets
- Category-based organization
- Clean and simple interface

## Database Structure

The application uses the following tables:
- `tickets`: Store ticket information
- `users`: User management
- `comments`: Ticket comments
- `sla_policies`: SLA configuration

## Troubleshooting

1. **Can't access the application**
   - Verify XAMPP is running (both Apache and MySQL services)
   - Check if files are in the correct directory
   - Ensure PHP is properly configured in XAMPP

2. **Database errors**
   - Make sure MySQL service is running in XAMPP
   - Try running init.php again
   - Check MySQL credentials in dbConnect.php

3. **Permission issues**
   - Ensure XAMPP has necessary permissions
   - Check file/folder permissions

## Security Notes

- This is a minimal implementation for demonstration purposes
- For production use, implement proper authentication
- Secure database credentials
- Add input validation and sanitization
- Use HTTPS in production

## Contributing

Feel free to fork and submit pull requests to improve the application.

## License

MIT License - feel free to use and modify for your needs.
