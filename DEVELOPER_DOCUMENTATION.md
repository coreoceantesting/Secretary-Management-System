# Secretary Management System - Developer Documentation

## Project Overview
Secretary Management System is a Laravel-based web application designed to manage municipal meetings, agendas, goshwaras (administrative notices), attendance, and proceedings. The system implements a multi-level approval workflow for agendas before they are finalized by the Mayor.

## Technology Stack
- **Framework**: Laravel 10
- **Database**: MySQL
- **Frontend**: Bootstrap 5, jQuery, SweetAlert2
- **Authentication**: Laravel Sanctum
- **Authorization**: Spatie Laravel Permission
- **PDF Generation**: Barryvdh Snappy PDF, PDFMerge
- **File Storage**: Laravel Storage (Public Disk)

## Project Structure

```
Secretary-Management-System/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AgendaController.php
│   │   │   ├── AgendaApprovalController.php
│   │   │   ├── AttendanceController.php
│   │   │   ├── GoshwaraController.php
│   │   │   ├── ScheduleMeetingController.php
│   │   │   └── ... (other controllers)
│   │   └── Requests/
│   ├── Models/
│   │   ├── Agenda.php
│   │   ├── Goshwara.php
│   │   ├── ScheduleMeeting.php
│   │   ├── Attendance.php
│   │   └── ... (other models)
│   └── Repository/
│       ├── AgendaRepository.php
│       ├── AttendanceRepository.php
│       └── ... (other repositories)
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── resources/
│   ├── views/
│   │   ├── agenda/
│   │   ├── attendance/
│   │   ├── goshwara/
│   │   ├── master/
│   │   └── ... (other views)
│   └── css/
├── routes/
│   └── web.php
└── config/

```

## Database Schema

### Key Tables

#### agendas
- id (PK)
- meeting_id (FK)
- subject
- file
- pdf
- date
- time
- place
- is_meeting_schedule (boolean)
- is_head_clerk_approved (boolean)
- is_office_superintendent_approved (boolean)
- is_deputy_secretary_approved (boolean)
- is_secretary_approved (boolean)
- is_mayor_finalised (boolean)
- head_clerk_approved_datetime
- office_superintendent_approved_datetime
- deputy_secretary_approved_datetime
- secretary_approved_datetime
- mayor_view_datetime

#### goshwaras
- id (PK)
- meeting_id (FK)
- department_id (FK)
- outward_no
- subject
- file
- is_sent (boolean)
- is_mayor_selected (boolean)
- status (enum: pending, closed, suspended)
- selected_datetime
- selected_by

#### schedule_meetings
- id (PK)
- agenda_id (FK)
- meeting_id (FK)
- unique_id
- date
- time
- place
- is_meeting_completed (boolean)
- is_meeting_reschedule (boolean)
- is_meeting_cancel (boolean)
- meeting_end_date
- meeting_end_time
- meeting_end_reason

#### attendance
- id (PK)
- schedule_meeting_id (FK)
- meeting_id (FK)
- member_id (FK)
- in_time
- out_time

#### assign_goshwara_to_agendas
- id (PK)
- agenda_id (FK)
- goshwara_id (FK)

## User Roles & Permissions

### Roles
1. **Admin** - Full system access
2. **Mayor** - Final approval of agendas
3. **Secretary** - Approves agendas from Deputy Secretary
4. **Deputy Secretary** - Approves agendas from Office Superintendent
5. **Office Superintendent** - Approves agendas from Head Clerk
6. **Head Clerk** - First level approval of agendas
7. **Home Department** - Creates agendas and schedules meetings
8. **Department** - Uploads and sends goshwaras
9. **DMC** - Views agendas and meetings

### Key Permissions
- `agenda.view` - View agendas
- `agenda.create` - Create agendas
- `agenda.edit` - Edit agendas
- `agenda.delete` - Delete agendas
- `agenda-approval.pending` - Access pending approvals
- `goshwara.view` - View goshwaras
- `goshwara.create` - Create goshwaras
- `goshwara.send` - Send goshwaras
- `attendance.view` - View attendance
- `schedule_meeting.view` - View scheduled meetings

## Core Workflows

### 1. Agenda Approval Workflow

```
Agenda Created (is_meeting_schedule = 1)
    ↓
Head Clerk Review → Approve (is_head_clerk_approved = 1)
    ↓
Office Superintendent Review → Approve (is_office_superintendent_approved = 1)
    ↓
Deputy Secretary Review → Approve (is_deputy_secretary_approved = 1)
    ↓
Secretary Review → Approve (is_secretary_approved = 1)
    ↓
Mayor Final Approval → Approve (is_mayor_finalised = 1)
    ↓
Schedule Meeting Created
    ↓
Final Agenda Ready
```

### 2. Goshwara Management Workflow

```
Department Uploads Goshwara
    ↓
Goshwara Sent (is_sent = 1)
    ↓
Mayor Selects Goshwaras for Agenda
    ↓
Goshwaras Assigned to Agenda
    ↓
Goshwaras Categorized:
  - Suspended (stagit) - Previously suspended
  - Pending (pralambit) - Created before previous meeting
  - New (Naveen) - Created after previous meeting
    ↓
Goshwara Status Updated During Attendance:
  - Pending
  - Closed (samapt)
  - Suspended (stagit)
```

### 3. Attendance Marking Workflow

```
Meeting Scheduled
    ↓
Attendance Page Opened
    ↓
Mark Member Attendance (In/Out Time)
    ↓
Mark Department Attendance
    ↓
Update Goshwara Status
    ↓
Close Meeting
    ↓
Meeting Marked as Completed
    ↓
Agenda Removed from Attendance List
```

## Key Controllers & Methods

### AgendaApprovalController

**pendingAgendas()**
- Fetches pending agendas based on user role
- Returns agendas awaiting current user's approval

**approve($id)**
- Marks agenda as approved by current role
- Updates corresponding approval flag and datetime
- For Mayor: Also sets is_mayor_finalised and creates ScheduleMeeting

**view($id)**
- Displays agenda details for approval
- Shows approval history
- Displays next role in workflow
- Shows associated goshwaras

**forward($id)**
- Resets current role's approval status
- Sends agenda back for revision

**getNextRole($user)**
- Determines next role in approval chain
- Returns role name for display

### AttendanceController

**index()**
- Lists all pending meetings for attendance marking
- Filters by is_meeting_completed = 0

**show($id)**
- Displays attendance marking form
- Shows member list with attendance fields
- Shows department attendance section
- Shows goshwara status section

**store(AttendanceRequest $request)**
- Saves member attendance records
- Saves department attendance records
- Marks meeting as completed if close_meeting flag set
- Returns JSON for AJAX requests

**updateGoshwaraStatus(Request $request)**
- Updates goshwara status (pending/closed/suspended)
- Called via AJAX from attendance page

### AgendaController

**index()**
- Shows pending agendas (is_mayor_finalised = 0)
- Filters based on user role

**selectMeeting(Request $request)**
- Fetches goshwaras for selected meeting
- Categorizes goshwaras by status
- Returns JSON response

**store(AgendaRequest $request)**
- Creates new agenda
- Assigns selected goshwaras
- Generates merged PDF (agenda + goshwara PDFs)
- Sets is_meeting_schedule = 1

## Repository Pattern

All data operations use Repository pattern for abstraction:

### AgendaRepository
- `index()` - Get agendas based on user role
- `store($request)` - Create agenda with goshwaras
- `update($request, $id)` - Update agenda
- `getAddNotAssignedGoshwara($meetingId)` - Get unassigned goshwaras
- `finalAgendaList()` - Get approved agendas

### AttendanceRepository
- `index()` - Get pending meetings
- `store($request)` - Save attendance
- `show($id)` - Get meeting details
- `getMeetingMembers($meetingId)` - Get members for meeting
- `getAgendaGoshwaras($agendaId)` - Get goshwaras for agenda
- `updateGoshwaraStatus($request)` - Update goshwara status

## API Endpoints

### Agenda Routes
- `GET /agenda` - List pending agendas
- `POST /agenda` - Create agenda
- `GET /agenda/{id}/edit` - Edit agenda
- `PUT /agenda/{id}` - Update agenda
- `DELETE /agenda/{id}` - Delete agenda
- `GET /agenda/final-agenda-list` - List approved agendas
- `GET /agenda/meeting/select-meeting` - Get goshwaras for meeting (AJAX)

### Agenda Approval Routes
- `GET /agenda-approval/pending` - List pending approvals
- `GET /agenda-approval/{id}/view` - View agenda for approval
- `POST /agenda-approval/{id}/approve` - Approve agenda (AJAX)
- `POST /agenda-approval/{id}/forward` - Forward agenda (AJAX)

### Attendance Routes
- `GET /attendance` - List pending meetings
- `GET /attendance/{id}` - Show attendance form
- `POST /attendance` - Save attendance
- `POST /attendance/update/singleMark` - Mark single member (AJAX)
- `POST /attendance/update/saveDepartmentSingleMark` - Mark department (AJAX)
- `POST /attendance/update/goshwara-status` - Update goshwara status (AJAX)
- `GET /attendance/startMeetingSendSms` - Send SMS/pause meeting (AJAX)

## Frontend Components

### SweetAlert2 Usage
- Confirmation dialogs for critical actions
- Success/error notifications
- Used in: Close meeting, approve agenda, forward agenda

### AJAX Patterns
- Goshwara status updates
- Member attendance marking
- Department attendance marking
- Agenda approval/forward

### Form Validation
- Server-side: Laravel Form Requests
- Client-side: HTML5 validation + custom jQuery

## File Upload & Storage

### Goshwara Files
- Path: `storage/app/public/goshwara/`
- Accessible via: `asset('storage/goshwara/filename')`

### Agenda PDFs
- Path: `storage/app/public/pdf/`
- Generated by merging agenda PDF + goshwara PDFs
- Accessible via: `asset('storage/pdf/filename')`

## Common Development Tasks

### Adding New Role
1. Create role in seeder: `Role::create(['name' => 'New Role'])`
2. Assign permissions: `$role->syncPermissions([...])`
3. Add role check in controllers: `Auth::user()->hasRole('New Role')`
4. Update sidebar visibility with permission checks

### Adding New Permission
1. Create in seeder: `Permission::create(['name' => 'new.permission'])`
2. Assign to roles: `$role->givePermissionTo('new.permission')`
3. Use in views: `@can('new.permission')`
4. Use in controllers: `$this->authorize('new.permission')`

### Creating New Agenda Status
1. Add column to agendas table migration
2. Update Agenda model fillable array
3. Add approval logic in AgendaApprovalController
4. Update getNextRole() method
5. Update view to show new status

### Adding Goshwara Status
1. Update enum in migration: `enum('status', ['pending', 'closed', 'suspended', 'new_status'])`
2. Update view dropdown options
3. Update repository logic if needed

## Error Handling

### Try-Catch Pattern
All repository methods use try-catch with DB transactions:
```php
DB::beginTransaction();
try {
    // Operations
    DB::commit();
    return true;
} catch (Exception $e) {
    Log::info($e);
    DB::rollback();
    return false;
}
```

### AJAX Error Handling
- 422: Validation errors
- 500: Server errors
- Display SweetAlert with error message

## Performance Considerations

### Query Optimization
- Use `with()` for eager loading relationships
- Use `whereIn()` for multiple IDs
- Add indexes on frequently queried columns

### Caching
- Consider caching role/permission checks
- Cache meeting and department lists

### File Handling
- Validate file types and sizes
- Use queue for PDF generation if needed
- Clean up temporary files

## Testing Workflow

### Manual Testing Checklist
1. Test each role's approval workflow
2. Verify goshwara categorization
3. Test attendance marking
4. Verify meeting completion
5. Check PDF generation
6. Test permission restrictions

### Common Issues & Solutions

**Issue**: Agenda not appearing in pending approvals
- Check: is_meeting_schedule = 1
- Check: Previous approval flags are correct
- Check: User has correct role

**Issue**: Goshwara not appearing in agenda
- Check: is_sent = 1
- Check: Not already assigned to another agenda
- Check: Meeting ID matches

**Issue**: Attendance not saving
- Check: CSRF token in form
- Check: Schedule meeting ID is valid
- Check: Member IDs are valid

**Issue**: PDF not generating
- Check: Goshwara files exist
- Check: Storage permissions
- Check: Snappy/wkhtmltopdf installed

## Deployment Checklist

1. Run migrations: `php artisan migrate`
2. Run seeders: `php artisan db:seed`
3. Generate app key: `php artisan key:generate`
4. Set file permissions: `chmod -R 775 storage bootstrap/cache`
5. Create storage link: `php artisan storage:link`
6. Clear cache: `php artisan cache:clear`
7. Optimize: `php artisan optimize`

## Useful Commands

```bash
# Create new migration
php artisan make:migration create_table_name

# Create new model
php artisan make:model ModelName

# Create new controller
php artisan make:controller ControllerName

# Create new request
php artisan make:request RequestName

# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Seed database
php artisan db:seed

# Clear cache
php artisan cache:clear

# Generate app key
php artisan key:generate

# Create storage link
php artisan storage:link
```

## Code Standards

### Naming Conventions
- Controllers: PascalCase (AgendaController)
- Models: PascalCase (Agenda)
- Methods: camelCase (getAgendaGoshwaras)
- Variables: camelCase (agendaId)
- Database columns: snake_case (is_meeting_schedule)
- Routes: kebab-case (/agenda-approval/pending)

### File Organization
- One model per file
- One controller per resource
- Repository per model
- Views organized by feature

### Comments
- Add comments for complex logic
- Document public methods
- Explain business rules

## Security Considerations

1. **Authentication**: All routes protected with auth middleware
2. **Authorization**: Use policies and permissions
3. **CSRF Protection**: All forms include @csrf
4. **Input Validation**: Use Form Requests
5. **SQL Injection**: Use parameterized queries (Eloquent)
6. **File Upload**: Validate file types and sizes
7. **XSS Protection**: Use Blade escaping {{ }}

## Future Enhancements

1. Add email notifications for approvals
2. Implement SMS notifications
3. Add audit logging
4. Create API endpoints
5. Add dashboard analytics
6. Implement document versioning
7. Add bulk operations
8. Create mobile app

---

**Last Updated**: 2024
**Version**: 1.0
**Maintained By**: Development Team
