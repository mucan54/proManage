# ProManage - Project Management API

A comprehensive project management system built with Laravel, featuring role-based access control, project management, task assignment, and collaborative commenting.

## Features

- **Authentication**: User registration, login, logout with Laravel Sanctum
- **Role-based Access Control**: Admin, Manager, and User roles
- **Project Management**: Create, read, update, delete projects
- **Task Management**: Assign tasks to users, track progress, set priorities
- **Comments System**: Collaborative commenting on tasks
- **RESTful API**: Complete API with proper HTTP status codes
- **Database Seeding**: Pre-populated test data for immediate testing

## Requirements

- PHP 8.1 or higher
- Composer
- Node.js & NPM
- SQLite (included) or MySQL/PostgreSQL

## Installation & Setup

### 1. Clone the Repository
```bash
git clone <repository-url>
cd proManage
```

### 2. Install Dependencies
```bash
# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install
```

### 3. Environment Configuration
```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

### 4. Database Setup
```bash
# Create database tables
php artisan migrate

#Seed the roles and permissions
php artisan db:seed --class=RolePermissionSeeder

# Seed the database with test data
php artisan db:seed
```

### 5. Start the Development Server
```bash
# Start Laravel development server
php artisan serve

# In another terminal, compile assets (if needed)
npm run dev
```

The application will be available at `http://localhost:8000`

## Seeded Test Data

The database seeder creates the following test data for immediate API testing:

### Users (All passwords: `password`)
- **3 Admins**: admin1@example.com, admin2@example.com, admin3@example.com
- **3 Managers**: manager1@example.com, manager2@example.com, manager3@example.com
- **5 Regular Users**: user1@example.com, user2@example.com, user3@example.com, user4@example.com, user5@example.com

### Data Structure
- **5 Projects** created by admins/managers
- **10 Tasks** assigned to various users
- **10 Comments** on different tasks

## API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication
All protected endpoints require a Bearer token in the Authorization header:
```
Authorization: Bearer <your-token>
```

### Available Endpoints

#### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user (authenticated)
- `GET /api/user` - Get current user info (authenticated)

#### Projects
- `GET /api/projects` - List all projects (paginated)
- `GET /api/projects/{id}` - Get specific project
- `POST /api/projects` - Create new project
- `PUT /api/projects/{id}` - Update project
- `DELETE /api/projects/{id}` - Delete project
- `GET /api/projects/{id}/tasks` - Get project tasks

#### Tasks
- `GET /api/tasks` - List all tasks (paginated)
- `GET /api/tasks/{id}` - Get specific task
- `POST /api/tasks` - Create new task
- `PUT /api/tasks/{id}` - Update task
- `DELETE /api/tasks/{id}` - Delete task
- `GET /api/tasks/{id}/comments` - Get task comments
- `POST /api/tasks/{id}/comments` - Add comment to task

#### Comments
- `GET /api/comments` - List all comments (paginated)
- `GET /api/comments/{id}` - Get specific comment
- `POST /api/comments` - Create new comment
- `PUT /api/comments/{id}` - Update comment
- `DELETE /api/comments/{id}` - Delete comment

## Postman Collection

Import the `postman_collection.json` file into Postman for easy API testing:

1. Open Postman
2. Click "Import" 
3. Select the `postman_collection.json` file
4. The collection includes:
   - Pre-configured requests for all endpoints
   - Environment variables for base URL and auth token
   - Test scripts that automatically capture auth tokens
   - Sample requests with proper JSON payloads

### Using the Postman Collection

1. **Set Base URL**: Update the `base_url` variable to your local server URL (default: `http://localhost:8000`)

2. **Authenticate**: Use one of the login requests to get an auth token:
   - Login as Admin: `admin1@example.com` / `password`
   - Login as Manager: `manager1@example.com` / `password`
   - Login as User: `user1@example.com` / `password`

3. **Auto Token Management**: The login requests automatically save the auth token for subsequent requests

## Role-Based Permissions

### Admin
- Full access to all projects, tasks, and comments
- Can manage users and system settings
- Can create, update, delete any resource

### Manager
- Can create and manage projects
- Can assign tasks to team members
- Can view and comment on all tasks in their projects

### User
- Can view assigned tasks
- Can comment on tasks
- Can update task status
- Limited project visibility

## Development Commands

```bash
# Run migrations
php artisan migrate

# Reset database and reseed
php artisan migrate:fresh --seed

# Run tests
php artisan test

# Generate API documentation
php artisan route:list

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

## Technology Stack

- **Backend**: Laravel 11
- **Authentication**: Laravel Sanctum
- **Database**: SQLite (default) / MySQL / PostgreSQL
- **API**: RESTful JSON API
- **Testing**: PHPUnit
- **Code Standards**: PSR-12

## Project Structure

```
app/
├── Http/Controllers/     # API Controllers
├── Models/              # Eloquent Models
├── Policies/            # Authorization Policies
├── Services/            # Business Logic Services
├── Jobs/                # Queue Jobs
└── Mail/                # Email Templates

database/
├── migrations/          # Database Migrations
├── seeders/             # Database Seeders
└── factories/           # Model Factories

routes/
└── api.php             # API Routes
```

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests for new functionality
5. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
