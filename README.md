OUDDA | عُدّة

Smart Asset & Equipment Management System

OUDDA is a smart web-based system designed to manage and track assets and equipment in universities, schools, laboratories, and organizations.

The system uses QR codes to simplify asset identification, tracking, and management throughout the asset lifecycle.

Main Features

- Asset Management: Register, update, and track assets and equipment.
- QR Code Tracking: Identify assets quickly using QR codes.
- Location Management: Organize assets by buildings, rooms, and locations.
- Borrowing & Returns: Manage equipment borrowing and return operations.
- Maintenance Management: Record maintenance requests, faults, and repairs.
- Asset Lifecycle: Track asset history and status.
- User Management: Manage users and access permissions.
- Reports & Statistics: Generate reports about assets, borrowing, and maintenance.

Technologies Used

- PHP
- Laravel
- Supabase (PostgreSQL)
- HTML
- CSS
- JavaScript

Project Purpose

The main goal of OUDDA is to improve asset management efficiency, reduce equipment loss, organize borrowing operations, and provide accurate information about assets and their maintenance history.

Installation

1. Clone the repository:
   
   git clone https://github.com/abdulrhman4iss/OUDDA-Asset-Management-System.git

2. Navigate to the project directory:
   
   cd OUDDA-Asset-Management-System

3. Install PHP dependencies:
   
   composer install

4. Create your environment file:
   
   cp .env.example .env

5. Generate the application key:
   
   php artisan key:generate

6. Configure your Supabase PostgreSQL database connection in the ".env" file.

7. Run database migrations:
   
   php artisan migrate

8. Start the development server:
   
   php artisan serve

License

This project is developed for academic and educational purposes.