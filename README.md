# Ubao — build a Trello-style Kanban board in Laravel

Source code for the **Code with SJM** course *How to Build a Trello Clone in Laravel 13 (Livewire 4 Drag and Drop +
Reverb, Full Course)* on [youtube.com/@codewithsjm](https://www.youtube.com/@codewithsjm).

Ubao ("board" in Swahili) is a team Kanban board: boards with columns of cards, drag and drop for cards and columns
(saved in order), a card panel with a description, due dates, labels, a checklist and comments, members with roles
(owner, editor, viewer) enforced by a policy, live updates for everyone on the board, the faces of who's looking right
now, an activity log with toasts, and search with filters.

**Stack:** Laravel 13 · Livewire 4 (single-file components, `wire:sort`) · Flux UI ·
[Laravel Reverb](https://reverb.laravel.com) · Laravel Echo · Alpine.js · Tailwind CSS 4 · SQLite · Pest

## Follow along part by part

Every step in the video is one commit (`kb05.2 …`), and every part ends at a tag. Check out a tag to see the code
exactly as it is at the end of that part:

| Tag | Part |
|---|---|
| `kb00` | A fresh Laravel Livewire starter kit |
| `kb01` | A fresh Livewire app |
| `kb02` | Boards, columns and cards |
| `kb03` | Your boards |
| `kb04` | The board |
| `kb05` | Drag and drop |
| `kb06` | Card details |
| `kb07` | Checklists and comments |
| `kb08` | Members and roles |
| `kb09` | Live updates with Reverb |
| `kb10` | Who's on the board |
| `kb11` | Activity log |
| `kb12` | Search and filters |

```bash
git checkout kb05   # the code at the end of part 5
git checkout main   # back to the finished app
```

## Run it

You need PHP 8.4, Composer and Node.js.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Reverb needs an app id, key and secret in `.env`: fill in `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`
with any random values (for example `123456`, and two random strings of letters and digits). Never commit them.
Then create the database and start everything (the Laravel server, a queue worker, Vite and Reverb):

```bash
php artisan migrate --seed
composer run dev
```

Open http://127.0.0.1:8000 in two different browsers (or one normal and one private window) and sign in as two people
of the demo team, Pamoja Digital:

| Email | Password | Role on "Kilimanjaro Coffee website" |
|---|---|---|
| `neema@ubao.test` | `password` | Owner |
| `daudi@ubao.test` | `password` | Editor |
| `rehema@ubao.test` | `password` | Viewer |
| `elia@ubao.test` | `password` | Not a member (gets a 403) |

Run the tests with `php artisan test`.

## License

MIT — see [LICENSE](LICENSE).
