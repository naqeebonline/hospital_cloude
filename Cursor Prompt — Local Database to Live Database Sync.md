# Implement Smart Local → Live Database Synchronization

## IMPORTANT — READ BEFORE MAKING ANY CHANGES

First, **read and understand the complete existing project**.

Do not start implementing immediately.

Inspect:

- All Models
- All Controllers
- Services
- Repositories
- Jobs
- Events/Listeners
- Routes
- Form Requests
- Database queries
- DB::table() usage
- Raw SQL queries
- Transactions
- Create/update/delete operations
- Existing migrations
- Existing database relationships
- Existing authentication/authorization
- Existing modules and business logic

Understand how the application currently stores data locally.

The existing application must continue working exactly as it currently works.

---

# CORE REQUIREMENT

The application will operate in this architecture:

```text
LOCAL APPLICATION
       |
       | User creates/updates/deletes data
       v
LOCAL DATABASE
       |
       | Sync Queue
       v
LOCAL → LIVE SYNC
       |
       v
LIVE DATABASE
       |
       v
ONLINE APPLICATION
(Read Only)
```

### LOCAL DATABASE

The local database is the **source of truth for data entry**.

Users will:

- Insert records locally
- Update records locally
- Delete records locally

The record must first be saved successfully in the **local database**.

After the local operation succeeds, the synchronization mechanism should register the required sync operation.

Then the local data should be synchronized to the live database.

---

# LIVE APPLICATION

The online/live application will be **READ ONLY**.

Nobody should be able to:

- Insert data from the online application
- Update data from the online application
- Delete data from the online application

The live application is only for:

- Viewing records
- Searching records
- Reports
- Printing
- Other read-only operations

Do NOT redesign the existing application unnecessarily.

---

# VERY IMPORTANT DATABASE RESTRICTION

## DO NOT CHANGE EXISTING DATABASE STRUCTURE

This is a strict requirement.

Do NOT modify existing tables.

Do NOT:

- Add columns to existing tables
- Remove columns
- Rename columns
- Change column types
- Change indexes
- Change existing primary keys
- Change existing foreign keys
- Add sync columns such as `is_sync`
- Modify existing relationships because of synchronization

The existing database structure must remain exactly as it is.

### ALLOWED

You may create **new synchronization-related tables** if required.

For example:

```text
sync_queue
```

or another appropriate table.

But synchronization must be implemented **without changing any existing business table**.

---

# SYNC QUEUE

Create a dedicated synchronization queue table if required.

The queue should contain enough information to identify:

- Table
- Record
- Operation
- Latest state/action
- Created/updated time
- Retry information
- Error information if necessary

However, do not add synchronization columns to existing tables.

Design the queue carefully after understanding the existing application.

---

# CRITICAL REQUIREMENT — DUPLICATE QUEUE ENTRIES

The same row can be changed multiple times before synchronization.

Example:

```text
Patient ID 100
    ↓
INSERT
    ↓
UPDATE
    ↓
UPDATE
    ↓
UPDATE
```

I DO NOT want:

```text
sync_queue

patient 100 INSERT
patient 100 UPDATE
patient 100 UPDATE
patient 100 UPDATE
```

Instead, there should be **one pending synchronization entry for that row**.

Example:

```text
sync_queue

table = patients
record_id = 100
operation = UPDATE
```

The queue must represent the **latest required state/action**.

---

# SMART QUEUE DEDUPLICATION

Whenever a local operation occurs:

## If no queue entry exists

Create one.

## If a queue entry already exists for the same table + record

DO NOT create another queue record.

Update the existing queue entry to represent the latest required operation/state.

Example:

```text
patients / 100
```

If the following occurs before sync:

```text
UPDATE
UPDATE
UPDATE
```

there should still be only:

```text
patients / 100 / UPDATE
```

---

# INSERT → UPDATE CASE

If a new record is created locally:

```text
INSERT patient 100
```

Queue:

```text
patients / 100 / INSERT
```

Then the user updates the same patient before synchronization:

```text
UPDATE patient 100
```

Do NOT create another queue row.

Keep:

```text
patients / 100 / INSERT
```

because the live database still needs the record to be created, and the latest local version should be sent when synchronization occurs.

When syncing, the complete/latest local record should be used.

---

# INSERT → UPDATE → UPDATE

Example:

```text
INSERT
UPDATE
UPDATE
UPDATE
```

Queue must remain:

```text
INSERT
```

The synchronization process must send the **latest local record state** to live.

Do not replay every historical update.

---

# UPDATE → UPDATE → UPDATE

If the record already exists on live:

```text
UPDATE
UPDATE
UPDATE
```

Queue should contain only:

```text
UPDATE
```

At synchronization time, update live using the **latest local record values**.

---

# DELETE CASE

Handle delete operations intelligently.

If a record is:

```text
INSERT locally
UPDATE locally
DELETE locally
```

before synchronization, there is no reason to send INSERT/UPDATE to live.

The queue should ultimately represent that the record does not need to exist on live.

If the record never existed on live, the synchronization system should simply remove/resolve the pending queue item without trying to create it remotely.

If the record already exists on live and is deleted locally, the queue should represent:

```text
DELETE
```

and synchronization should delete the corresponding live record.

Do not introduce soft-delete requirements into existing tables.

---

# LATEST LOCAL STATE

The synchronization system must NOT replay every database operation.

The principle is:

```text
LOCAL DATABASE = SOURCE OF TRUTH
```

Therefore:

```text
Local record latest state
        ↓
Sync
        ↓
Live record latest state
```

For UPDATE operations, always read the current/latest record from the local database immediately before syncing.

Do not rely on old queue payload data if it can become stale.

---

# ELOQUENT REQUIREMENT

Review the entire project.

Wherever database operations can reasonably be implemented using Laravel Eloquent, use Eloquent.

Look for:

```php
DB::table()
DB::select()
DB::insert()
DB::update()
DB::delete()
DB::statement()
DB::raw()
```

and other raw query patterns.

Convert them to Eloquent where appropriate.

Examples:

```php
DB::table('patients')->where('id', $id)->first();
```

should preferably become:

```php
Patient::find($id);
```

Likewise:

```php
DB::table('patients')->where('id', $id)->update($data);
```

should preferably use:

```php
$patient->update($data);
```

However, DO NOT blindly convert queries.

Preserve:

- Performance
- Existing functionality
- Complex joins
- Aggregations
- Reports
- Special SQL functionality

Use Eloquent where it makes the code cleaner and reliable.

---

# IMPORTANT — ALL WRITE OPERATIONS MUST BE CAPTURED

Find every location where application data is:

- Created
- Updated
- Deleted

Synchronization must not depend only on one controller.

Review:

- Controllers
- Models
- Services
- Repositories
- Commands
- Jobs
- Events
- Listeners
- Module-specific code
- AJAX endpoints
- API endpoints

Make sure local database changes are consistently captured by the synchronization mechanism.

---

# PREFERRED ARCHITECTURE

Use a centralized synchronization mechanism rather than writing synchronization logic separately in every controller.

For example:

```text
Local Model Operation
        ↓
Sync Tracking Mechanism
        ↓
sync_queue
        ↓
Sync Service
        ↓
Live Database
```

Use Laravel's existing architecture where possible.

Consider using:

- Eloquent Model Events
- Observers
- A centralized SyncService
- A SyncQueue model
- Laravel Jobs if appropriate

But first inspect the current project and choose the architecture that fits it best.

Do not unnecessarily rewrite existing controllers.

---

# LOCAL DATABASE CONNECTION

The local database must remain the database where normal application operations happen.

Example:

```text
LOCAL DB
    ↓
normal application operation
    ↓
commit
    ↓
sync queue
```

The local operation must succeed before it is considered ready for synchronization.

---

# TRANSACTION SAFETY

Where appropriate, use database transactions so that:

```text
Business Data Change
+
Sync Queue Registration
```

are consistent.

Do not create a situation where:

```text
Record saved
but queue missing
```

or:

```text
Queue exists
but record was never saved
```

Use the existing project's transaction patterns where possible.

---

# LIVE DATABASE CONNECTION

Create a separate database connection for the live database.

Do not change the existing local database connection.

Use environment configuration for live credentials.

For example, conceptually:

```env
LIVE_DB_CONNECTION=mysql
LIVE_DB_HOST=
LIVE_DB_PORT=
LIVE_DB_DATABASE=
LIVE_DB_USERNAME=
LIVE_DB_PASSWORD=
```

Do not hard-code credentials.

Use Laravel's database connection system.

---

# LIVE DATABASE MUST BE WRITEABLE ONLY BY SYNC PROCESS

The online web application should not perform normal INSERT/UPDATE/DELETE operations.

The synchronization service is the controlled mechanism that writes to live.

Keep normal online controllers/read APIs read-only.

Do not allow users to create/update/delete data from the live application.

---

# SYNC PROCESS

Create a reliable synchronization service.

Conceptually:

```text
Get pending queue record
        ↓
Identify table
        ↓
Identify local record
        ↓
Read latest local record
        ↓
Determine operation
        ↓
Connect to LIVE DB
        ↓
Apply latest state
        ↓
Verify success
        ↓
Remove queue entry
```

---

# IMPORTANT — DO NOT SYNC OLD DATA

Before processing an UPDATE:

```text
Read current local row
```

Then update the live row with the current values.

This prevents outdated queued data from overwriting newer local changes.

---

# SUCCESSFUL SYNC

After a synchronization operation is confirmed successful:

**Hard delete the sync queue record.**

Do not keep successfully synchronized queue records.

No need to maintain historical sync records unless absolutely required for the synchronization mechanism.

The desired behavior is:

```text
Pending:
sync_queue contains record

Successful:
sync_queue record is HARD DELETED
```

---

# FAILURE / RETRY

If synchronization fails:

DO NOT delete the queue entry.

Keep it pending so it can be retried.

Store useful failure information in the queue if the new queue structure supports it.

The system should be able to retry failed synchronization later.

Do not lose unsynchronized data.

---

# CONCURRENCY

The synchronization system must be safe if:

- Multiple local users modify records
- Sync runs while users are working
- The same row changes several times
- A sync operation fails halfway
- The sync process is interrupted
- The network connection disappears

Avoid duplicate live writes where possible.

Prevent multiple sync workers from processing the exact same queue item simultaneously.

---

# ALL TABLES

I want synchronization to support **all relevant existing application tables**, not only selected tables.

First inspect the database and application.

Determine:

- Which tables contain business data
- Which models represent those tables
- Which tables are system/framework tables
- Which tables should not be synchronized

Do not assume table names.

Build the synchronization system based on the actual project.

---

# RELATIONSHIPS

Understand Eloquent relationships before synchronization.

For example:

```text
Patient
Admission
Investigation
Appointment
Pharmacy Sale
Sale Details
Purchase
Purchase Details
etc.
```

Do not blindly synchronize relationship data as nested JSON.

Each actual database row should be synchronized according to the existing database structure and foreign-key relationships.

Respect:

- Primary keys
- Foreign keys
- Existing relationships
- Existing IDs
- Existing UUIDs if already present

Do not introduce new IDs or columns into existing tables.

---

# PRIMARY KEY REQUIREMENT

The synchronization system must discover/use the existing primary key of each table.

Do not assume every table uses:

```text
id
```

unless inspection confirms it.

Support existing primary key structures where required.

---

# TABLE-SPECIFIC LOGIC

Do not assume every table can be synchronized with one blindly generic SQL statement.

First inspect the schema.

If most tables can use a generic mechanism, create a generic synchronization service.

For special tables, implement safe handling without changing their structure.

Do not break foreign-key dependencies.

---

# ORDER OF SYNCHRONIZATION

Consider dependency order.

For example:

```text
Parent
   ↓
Child
```

must be synchronized appropriately.

If foreign-key dependencies exist, process parent records before dependent records where necessary.

Analyze the actual project's relationships and implement the correct strategy.

---

# NO DATABASE STRUCTURE MODIFICATION

Before writing migrations, verify:

```text
Existing tables = UNCHANGED
```

The only allowed migration should be for a new synchronization table/system if required.

Do NOT generate migrations that modify existing application tables.

---

# CODE QUALITY

Use:

- Laravel conventions
- Eloquent models
- Model observers/events where appropriate
- Services
- Dependency injection
- Configuration
- Database transactions
- Proper exception handling
- Logging
- Clean separation of concerns

Avoid putting synchronization logic directly inside every controller.

---

# EXISTING FUNCTIONALITY MUST NOT BREAK

This is extremely important.

Before changing anything:

1. Read the existing project.
2. Understand current functionality.
3. Identify all CRUD operations.
4. Identify all existing models.
5. Identify relationships.
6. Identify existing database connections.
7. Identify module structure.
8. Identify all places where database writes occur.

Then implement synchronization with the **minimum necessary changes**.

Do not rewrite working business logic unnecessarily.

---

# IMPLEMENTATION PHASES

Work in this order.

## PHASE 1 — PROJECT AUDIT

Inspect the complete project.

Create an internal map of:

```text
Models
Controllers
Tables
Relationships
CRUD operations
Raw DB queries
Eloquent queries
Modules
APIs
Jobs
Events
```

Do not modify code yet.

---

## PHASE 2 — SYNCHRONIZATION DESIGN

Design:

```text
Sync Queue
Sync Model
Sync Service
Sync Observer/Event
Live DB Connection
Retry mechanism
Deduplication mechanism
```

Ensure the design does not require modifying existing tables.

---

## PHASE 3 — ELOQUENT CLEANUP

Where appropriate, replace raw/simple DB queries with Eloquent.

Do this carefully.

Do not break complex reports or performance-sensitive queries.

---

## PHASE 4 — LOCAL WRITE TRACKING

Ensure:

```text
INSERT
UPDATE
DELETE
```

performed locally result in the appropriate synchronization state.

---

## PHASE 5 — QUEUE DEDUPLICATION

Implement:

```text
same table + same primary key
        ↓
one queue record only
```

The queue must always represent the latest required synchronization action.

---

## PHASE 6 — LIVE SYNCHRONIZATION

Implement the service that transfers local changes to live.

Use the latest local record state.

---

## PHASE 7 — RETRY

Failed operations remain in the queue.

Successful operations are hard deleted from the queue.

---

## PHASE 8 — READ-ONLY ONLINE APPLICATION

Review online routes/controllers and ensure normal online users cannot perform:

```text
INSERT
UPDATE
DELETE
```

The online application remains for viewing/reporting/printing.

Do not break existing read functionality.

---

# EXAMPLE

Suppose:

```text
patients
id = 50
```

Local:

```text
name = Ali
age = 30
```

User changes it:

```text
age = 31
```

then:

```text
age = 32
```

then:

```text
age = 33
```

Queue must still have only:

```text
patients | 50 | UPDATE
```

During synchronization:

```text
Read patients.id=50 from LOCAL
```

Latest local value:

```text
age = 33
```

Then:

```text
LIVE patients.id=50
age = 33
```

After successful verification:

```text
DELETE sync_queue record
```

---

# ANOTHER EXAMPLE

Local:

```text
Create Sale #500
Update Sale #500
Update Sale #500
Update Sale #500
```

Do NOT create four/five queue records.

Only one pending synchronization item should exist.

The sync process reads the current local Sale #500 and synchronizes its latest state.

---

# FINAL REQUIREMENT

After implementation, verify the project with tests/scenarios for:

### Scenario 1

```text
Create locally
→ queue created
→ sync
→ live created
→ queue hard deleted
```

### Scenario 2

```text
Update locally
→ queue created
→ update again
→ same queue row updated
→ sync latest state
→ queue hard deleted
```

### Scenario 3

```text
Create
→ update
→ update
→ update
→ only one queue entry
→ sync latest state
```

### Scenario 4

```text
Update
→ sync fails
→ queue remains
→ retry
→ success
→ queue hard deleted
```

### Scenario 5

```text
Create
→ update
→ delete
before synchronization
```

Ensure the final synchronization behavior is correct and does not create unnecessary live records.

### Scenario 6

Verify foreign-key-dependent records synchronize safely.

### Scenario 7

Verify multiple sync attempts do not corrupt or duplicate live data.

---

# VERY IMPORTANT FINAL CHECK

Before finishing, report:

1. Which files were changed.
2. Which new files were created.
3. Which new migration/table was created.
4. Confirm that NO existing business table structure was changed.
5. List all existing tables/models covered by synchronization.
6. List any tables intentionally excluded and why.
7. List all controllers/models converted from raw DB queries to Eloquent.
8. Explain the queue deduplication strategy.
9. Explain how INSERT → UPDATE → UPDATE is handled.
10. Explain how DELETE is handled.
11. Explain retry behavior.
12. Explain how live application is kept read-only.
13. Explain how synchronization handles foreign-key dependencies.
14. Provide testing steps.

## NON-NEGOTIABLE RULES

- **Do not change existing database tables.**
- **Do not add sync columns to existing tables.**
- **Do not change existing business database structure.**
- **Local database is the writable/source database.**
- **Live application is read-only for normal users.**
- **Local changes synchronize to live.**
- **Do not create duplicate queue entries for the same table + primary key.**
- **Always synchronize the latest local state.**
- **Successful queue entries must be hard deleted.**
- **Failed queue entries must remain for retry.**
- **Use Eloquent wherever reasonably possible.**
- **Read the complete existing project before implementation.**
- **Do not unnecessarily rewrite existing business logic.**
- **Do not assume table names, primary keys, or relationships; inspect the actual project first.**
- **Do not implement a partial synchronization solution for only a few tables when the project contains additional business tables.**