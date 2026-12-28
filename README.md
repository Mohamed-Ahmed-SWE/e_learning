# Library Management System

A library site. Students search the books, then borrow, reserve or buy them and read the PDF in the browser. The admin manages the books, the users and the penalties. It is a team project, built with **Laravel** and **Bootstrap**.

![The home page, with the most borrowed books](docs/screenshots/home.jpg)

**[Watch the demo video](docs/demo.mp4)** (72 seconds, no sound): a student borrows, reads and reserves, then the admin adds a book, takes one back and gives a penalty.

## What each user can do

| User | Can |
|---|---|
| Admin | Add, edit and delete books and users. Take back a borrowed book. Give students penalties, and remove them |
| Student | Search by title, author or category. Borrow, reserve or buy a book, and read its PDF. Change the name, email, password and photo |

A new account is always a student. Only an admin can make another admin.

## Screenshots

| Search and browse | A book |
|---|---|
| ![The covers of the books](docs/screenshots/browse.jpg) | ![A book page with the borrow and purchase buttons](docs/screenshots/book.jpg) |

| The waiting line | Reading a book |
|---|---|
| ![A reserved book](docs/screenshots/reserved.jpg) | ![The PDF reader](docs/screenshots/pdf.jpg) |

| The admin's books | The admin's users |
|---|---|
| ![The books page of the admin](docs/screenshots/books.jpg) | ![The users page, with a colour for each penalty](docs/screenshots/users.jpg) |

## How to run

You need [PHP 8.2 or newer](https://www.php.net/), [Composer](https://getcomposer.org/), [Node.js 22](https://nodejs.org/), and MySQL or MariaDB ([XAMPP](https://www.apachefriends.org/) has PHP and the database together).

1. Copy the project, and install the libraries:

   ```bash
   git clone https://github.com/Mohamed-Ahmed-SWE/e_learning.git
   cd e_learning
   composer install
   npm install
   npm run build
   ```

2. Create an empty database named `library`.

3. Copy `.env.example` to a new file named `.env`. If your database user is not `root` without a password, change `DB_USERNAME` and `DB_PASSWORD` in it.

   To try the site without MySQL, replace all the lines that start with `DB_` with `DB_CONNECTION=sqlite`.

4. Prepare the site and start it:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan serve
   ```

   With SQLite, the second command asks to create the database file. Answer `Yes`.

5. Open <http://localhost:8000>, and log in with one of the demo accounts. The password of both is `password`.

   | User | Email |
   |---|---|
   | Admin | `admin@example.com` |
   | Student | `student@example.com` |

The demo accounts and books are invented, and they are added only when `APP_ENV` is `local`. Do not use them on a real server.

- To upload a PDF bigger than 2 MB, raise `upload_max_filesize` and `post_max_size` in your `php.ini`.
- The site sends no real emails until you set a mail server in `.env`. Until then, the "forgot password" link is written in `storage/logs/laravel.log`.

## Tests

```bash
php artisan test
```

They check the permissions, the penalties, the waiting line, the sign-up and the uploads. They use a database in the memory, and they run on GitHub with every push.

## How it works

```mermaid
flowchart LR
    Browser[Pages in the browser] --> Laravel
    Laravel --> Check[Role and penalty check]
    Check --> DB[(MySQL)]
    Check --> Files[Private PDF files]
```

```mermaid
erDiagram
    USER }o--o{ ROLE : has
    USER }o--o{ PENALTY : has
    USER ||--o{ BORROW : makes
    USER ||--o{ RESERVATION : makes
    USER ||--o{ PURCHASE : makes
    BOOK ||--o{ BORROW : has
    BOOK ||--o{ RESERVATION : has
    BOOK ||--o{ PURCHASE : has
```

- When a book is not available, students can reserve it. When it comes back, only the first student in the waiting line can take it.
- A LOW penalty stops borrowing and reserving. A HIGH penalty also stops opening the books. The admin removes them.
- A student can open a PDF only while borrowing the book, or after buying it.
- Five wrong passwords lock the login for a minute.
- The purchase button is a demo: there is no payment.

## Built with

Laravel 12, Blade, Bootstrap 5, Alpine.js, Vite, MySQL, PDF.js

This is a fork of [the team's repository](https://github.com/abdelrhmanmahdY/e_learning).

## License

[Apache License 2.0](LICENSE)
