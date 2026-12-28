# Learning Management System

A site for running courses online. The admin manages the people and the courses, teachers share files and assignments, and students send their solutions and see their grades. It is a team project, built with **Laravel** and **Vue**.

![The admin page, with the numbers of the system and three charts](docs/screenshots/admin.png)

## Demo video



https://github.com/user-attachments/assets/b7fc1d59-5845-4312-8896-20ceebbdc377


[Watch the demo](docs/demo.mp4)

## What each user can do

| User | Can |
|---|---|
| Admin | See the numbers of the system. Add, edit and delete students, teachers and courses. Enroll students in courses |
| Teacher | Add files and assignments to their own courses. Open the solutions, and give a grade with feedback |
| Student | See their courses and progress. Download the files, send a PDF or Word solution, and see the grade |

A new account is always a student. Only the admin adds teachers.

## Screenshots

| The student's courses | A course |
|---|---|
| ![Course cards with the progress of each one](docs/screenshots/student.png) | ![Files and assignments to download](docs/screenshots/course.png) |

| The teacher's assignments | A grade |
|---|---|
| ![A table of assignments with the solutions of the students](docs/screenshots/teacher.png) | ![A form with the grade and the feedback](docs/screenshots/grade.png) |

| The student sees the grade | The admin's students page |
|---|---|
| ![The assignment page with the grade and the feedback](docs/screenshots/result.png) | ![Cards of the students](docs/screenshots/students.png) |

## How to run

You need [PHP 8.2 or newer](https://www.php.net/), [Composer](https://getcomposer.org/) and [Node.js 22](https://nodejs.org/).

1. Install the libraries, and build the pages:

   ```bash
   composer install
   npm install
   npm run build
   ```

2. Copy `.env.example` to a new file named `.env`, then choose the database in it:

   - **SQLite**, the quick way: replace all the lines that start with `DB_` with `DB_CONNECTION=sqlite`.
   - **PostgreSQL**: create an empty database named `lms`, and write its password in `DB_PASSWORD`.

3. Prepare the site and start it:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```

   With SQLite, the second command asks to create the database file. Answer `Yes`.

4. Open <http://localhost:8000>, and log in with one of the demo accounts. The password of all of them is `password`.

   | User | Email |
   |---|---|
   | Admin | `admin@example.com` |
   | Teacher | `teacher1@example.com` |
   | Student | `student1@example.com` |

The demo accounts are only for trying the site on your computer. Do not use `--seed` on a real server.

To upload files bigger than 2 MB, raise `upload_max_filesize` and `post_max_size` in your `php.ini`.

## Tests

```bash
php artisan test
```

They check that each user can reach only their own courses and files, and they run on GitHub with every push.

## How it works

```mermaid
flowchart LR
    Browser[Vue pages] -->|Inertia and API| Laravel
    Laravel --> Roles[Role and course check]
    Roles --> DB[(Database)]
    Roles --> Files[Private files]
```

```mermaid
erDiagram
    ROLE ||--o{ USER : has
    USER ||--o{ COURSE : teaches
    USER ||--o{ ENROLLMENT : joins
    COURSE ||--o{ ENROLLMENT : has
    COURSE ||--o{ MATERIAL : has
    COURSE ||--o{ ASSIGNMENT : has
    ASSIGNMENT ||--o{ SUBMISSION : gets
    USER ||--o{ SUBMISSION : sends
```

- The files are not in the public folder. The site checks the user before it sends a file.
- A student can send one solution for each assignment.
- Five wrong passwords lock the login for a minute.

## Built with

Laravel 12, Vue 3, Inertia, Tailwind CSS, ApexCharts, PostgreSQL

## Team

- Mohamed Ahmed
- Zyad Ashraf
- Sana Elsayed
- Abdelrahman
- Fady Mahrous

This is a fork of [the team's repository](https://github.com/ZyadAsraf/Learning-Management-System).

## What I fixed in this fork

- **Permissions:** every request checks the role and the course. A new account is always a student.
- **Admin pages:** the windows for adding, editing and deleting work, and the numbers on the admin page are real.
- **Files:** materials, assignments and solutions are saved and sent only to people in the course.
- **Assignments and grading:** students can send their solutions, and teachers can give a grade with feedback.
- **Login:** the site uses the login session, not a token in the browser's storage.
- **Phones:** the pages have menus on small screens.
- **Setup:** updated the libraries, and added tests that run on GitHub.

## License

[MIT](LICENSE)
