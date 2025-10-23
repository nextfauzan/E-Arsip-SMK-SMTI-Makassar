# E-Arsip Dokumen - SMK SMTI Makassar

## Overview

E-Arsip Dokumen is a document archiving web application built for SMK SMTI Makassar using native PHP and MySQL. The application provides a complete document management system with user authentication, category-based organization, file uploads, search functionality, and role-based access control. It's designed as a self-contained, zero-configuration system that automatically initializes its database and schema on first run.

**IMPORTANT NOTE**: This application is designed to run on XAMPP (local Apache + MySQL environment), NOT on Replit. The user explicitly requested that the application should NOT be run on this server, but instead be copied to their local XAMPP installation.

## Recent Changes

**October 23, 2025**: 
- Initial implementation completed
- All core features implemented and tested
- Fixed download functionality to preserve file extensions correctly
- Application ready for deployment to user's XAMPP environment

## User Preferences

- Preferred communication style: Simple, everyday language (Indonesian)
- Deployment target: Local XAMPP installation (NOT Replit)
- Requested: No workflow/server running on Replit to save quota
- Requested: Simplest possible folder structure

## Project Structure

```
smti-e-arsip/
├── index.php           # Main application file (all-in-one routing and logic)
├── README.txt          # Indonesian installation instructions for XAMPP
├── uploads/            # Document storage directory
│   └── .htaccess      # Security protection for uploads folder
├── assets/
│   ├── css/
│   │   └── style.css  # Responsive styling
│   └── js/
│       └── script.js  # Client-side interactivity
└── replit.md          # This file - project documentation
```

## System Architecture

### Technology Stack
- **Backend**: Native PHP 8.0+ (no frameworks, no ORM)
- **Database**: MySQL 5.7+ with mysqli extension
- **Frontend**: HTML, CSS (custom styling), vanilla JavaScript
- **Server**: Apache via XAMPP

### Design Philosophy
The application follows a monolithic, self-bootstrapping architecture where all configuration is embedded directly in code rather than external configuration files. This eliminates the need for .env files, separate config files, or complex setup procedures.

**Key Architectural Decisions:**

1. **Self-Initializing Database**
   - On first access, the application automatically checks if the database exists
   - Creates `smti_e_arsip` database if missing
   - Executes DDL statements to create required tables (users, kategori, dokumen)
   - Seeds initial data (default admin user and 5 categories)
   - **Rationale**: Simplifies deployment and eliminates manual database setup steps

2. **Embedded Configuration**
   - Database credentials hardcoded in index.php (lines 4-7)
   - Default values: localhost, root user, no password, database name `smti_e_arsip`
   - **Rationale**: Prioritizes simplicity for educational/school environment over configurability

3. **File-Based Document Storage**
   - Documents stored in `/uploads` directory on filesystem
   - Metadata stored in MySQL database
   - Download feature preserves file extensions and MIME types correctly
   - **Rationale**: Simple, straightforward approach suitable for small-to-medium scale deployments

4. **Session-Based Authentication**
   - PHP native sessions for user authentication
   - Role-based access control (admin/user roles)
   - Default credentials: admin/admin123
   - **Rationale**: Native PHP sessions provide adequate security for internal school use

5. **Procedural PHP Approach**
   - Direct mysqli queries without abstraction layers
   - Procedural code structure rather than OOP
   - All routing and logic in single index.php file
   - **Rationale**: Lower learning curve, aligns with educational context, easier to understand and modify

6. **Single-File Application**
   - All PHP logic, routing, and HTML rendering in one index.php file
   - Simplified deployment and maintenance
   - **Rationale**: Minimizes file count and complexity for educational use

### Database Schema

**Tables:**
- `users`: User accounts with username, password (hashed with bcrypt), nama_lengkap, and role fields
- `kategori`: Document categories for organization (nama_kategori, deskripsi)
- `dokumen`: Document records with comprehensive metadata:
  - nama_dokumen: User-friendly document name
  - nomor_surat: Official document number
  - asal_dokumen: Source/origin of document
  - tanggal_dokumen: Document date
  - jenis_dokumen: Document type
  - kategori_id: Foreign key to kategori table
  - deskripsi: Description
  - nama_file: Actual filename on server (unique, with extension)
  - ukuran_file: File size in bytes
  - uploaded_by: Foreign key to users table

### File Upload & Download System
- **Upload**: Supports PDF, DOC, DOCX, JPG, JPEG, PNG, XLS, XLSX
- **Storage**: Files stored with unique filenames (uniqid() + original filename)
- **Security**: .htaccess prevents direct access and PHP execution in uploads folder
- **Download**: 
  - Preserves file extensions automatically
  - Sets correct MIME types using mime_content_type()
  - Case-insensitive extension detection
  - Prevents extension duplication in filenames

### Frontend Architecture
- Vanilla JavaScript for interactivity (no jQuery or frameworks)
- CSS with modern gradients and responsive design
- Form validation and auto-hiding alerts (5 second timeout)
- File size validation (client-side)
- Password strength validation
- Responsive sidebar navigation
- Mobile-friendly design with media queries

## Features Implemented

### For All Users (Admin & User)
1. **Login System**
   - Secure authentication with password hashing
   - Session-based access control
   
2. **Dashboard**
   - Statistics overview (total documents, categories, users)
   - Recent documents list
   
3. **Arsip Dokumen (Document Archive)**
   - View all documents with pagination-ready structure
   - Advanced filtering:
     - Free text search (nama, nomor surat, asal dokumen)
     - Category filter
     - Date range filter (tanggal dari - tanggal sampai)
   - Download documents with correct extensions
   - Delete own documents
   
4. **Upload Dokumen**
   - Comprehensive form with all metadata fields
   - Multi-format file upload
   - Client-side file size validation
   
5. **Profile & Change Password**
   - View user information
   - Change password with old password verification
   - Password confirmation validation

### For Admin Only
1. **Manajemen Kategori**
   - Add new categories
   - View category statistics (document count per category)
   
2. **Manajemen User**
   - Add new users (admin or regular user role)
   - View all users
   - Delete users (except self)

## External Dependencies

### Server Requirements
- **XAMPP**: Bundled Apache + MySQL + PHP development environment
- **PHP Extensions**: 
  - mysqli (database connectivity)
  - fileinfo (MIME type detection for downloads)

### Database
- **MySQL 5.7+**: Primary data store
- **Connection**: Direct mysqli connection without PDO or abstraction
- **Host**: localhost (default XAMPP configuration)
- **Auto-initialization**: Database and tables created automatically on first run

### File System
- **Uploads Directory**: Local filesystem storage for document files
- **Assets Directory**: Static CSS/JS resources
- **.htaccess**: Security configuration for uploads folder

### Third-Party Services
None - this is a fully self-contained application with no external API dependencies or third-party integrations.

## Security Features

1. **Password Security**
   - Passwords hashed with PHP's password_hash() (bcrypt)
   - Password verification with password_verify()
   
2. **SQL Injection Prevention**
   - All user inputs sanitized with mysqli_real_escape_string()
   - Integer inputs validated with intval()
   
3. **File Upload Security**
   - Extension whitelist validation
   - .htaccess prevents PHP execution in uploads folder
   
4. **Access Control**
   - Session-based authentication
   - Role-based access (admin/user)
   - Users can only delete their own documents (unless admin)
   
5. **XSS Prevention**
   - Output escaped with htmlspecialchars()

## Installation for XAMPP

Complete installation instructions are provided in README.txt (in Indonesian). Key steps:

1. Install XAMPP
2. Copy all files to htdocs folder
3. Start Apache and MySQL in XAMPP
4. Access http://localhost/smti-e-arsip/
5. Database and tables auto-create on first access
6. Login with admin/admin123

## Known Limitations & Future Enhancements

### Current Limitations
- No pagination (all records loaded at once)
- No document editing after upload
- No file type preview (only download)
- No audit log/activity history
- No backup/restore functionality built-in
- Maximum upload size depends on php.ini configuration

### Planned Enhancements (Next Phase)
- Backup and restore database functionality
- Document history/audit trail
- Report generation (per category, per date range)
- Export to Excel/PDF
- Document preview for PDF files
- Edit document metadata after upload
- Pagination for large document lists
- More granular access control per category

## Deployment Notes

**This application is NOT deployed on Replit.** It is designed to run on the user's local XAMPP installation. All files in this Replit project are provided as source code to be copied to the user's local environment.

The user explicitly requested:
- "jangan jalankan web nya di server ini yah karena saya ingin jalankan di xampp saya saja"
- "tolong buatkan tanpa boros kuota"

Therefore, NO Replit workflows have been configured, and the application should NOT be run on this server.
