// Library Book Manager in PHP (data is saved to library.json)

<?php
declare(strict_types=1);

class Book
{
    public function __construct(
        public readonly int $id,
        public string $title,
        public string $author,
        public int $year,
        public bool $available = true
    ) {}

    public function toArray(): array
    {
        return [
            'id'        => $this->id,
            'title'     => $this->title,
            'author'    => $this->author,
            'year'      => $this->year,
            'available' => $this->available,
        ];
    }

    public static function fromArray(array $data): Book
    {
        return new Book(
            (int) $data['id'],
            (string) $data['title'],
            (string) $data['author'],
            (int) $data['year'],
            (bool) $data['available']
        );
    }
}

class Library
{
    /** @var Book[] */
    private array $books = [];
    private int $nextId = 1;

    public function __construct(private string $file)
    {
        $this->load();
    }

    private function load(): void
    {
        if (!file_exists($this->file)) {
            return;
        }

        $data = json_decode((string) file_get_contents($this->file), true);
        if (!is_array($data)) {
            return;
        }

        foreach ($data as $row) {
            $book = Book::fromArray($row);
            $this->books[$book->id] = $book;
            $this->nextId = max($this->nextId, $book->id + 1);
        }
    }

    private function save(): void
    {
        $data = array_map(fn(Book $b) => $b->toArray(), array_values($this->books));
        file_put_contents($this->file, json_encode($data, JSON_PRETTY_PRINT));
    }

    public function add(string $title, string $author, int $year): Book
    {
        $book = new Book($this->nextId++, $title, $author, $year);
        $this->books[$book->id] = $book;
        $this->save();
        return $book;
    }

    public function remove(int $id): bool
    {
        if (!isset($this->books[$id])) {
            return false;
        }
        unset($this->books[$id]);
        $this->save();
        return true;
    }

    public function find(int $id): ?Book
    {
        return $this->books[$id] ?? null;
    }

    public function all(): array
    {
        return array_values($this->books);
    }

    public function search(string $keyword): array
    {
        return array_values(array_filter(
            $this->books,
            fn(Book $b) => stripos($b->title, $keyword) !== false
                        || stripos($b->author, $keyword) !== false
        ));
    }

    public function setAvailability(int $id, bool $available): string
    {
        $book = $this->find($id);

        if ($book === null) {
            return "Book not found.";
        }
        if ($book->available === $available) {
            return $available ? "That book is already in the library."
                              : "That book is already borrowed.";
        }

        $book->available = $available;
        $this->save();
        return $available ? "Returned: {$book->title}"
                          : "Borrowed: {$book->title}";
    }
}

function ask(string $prompt): string
{
    echo $prompt;
    return trim((string) fgets(STDIN));
}

function cut(string $text, int $length): string
{
    return strlen($text) > $length ? substr($text, 0, $length - 3) . '...' : $text;
}

function printBooks(array $books): void
{
    if (empty($books)) {
        echo "No books found.\n";
        return;
    }

    printf("\n%-4s %-28s %-20s %-6s %s\n", 'ID', 'Title', 'Author', 'Year', 'Status');
    echo str_repeat('-', 70) . "\n";

    foreach ($books as $b) {
        printf(
            "%-4d %-28s %-20s %-6d %s\n",
            $b->id,
            cut($b->title, 28),
            cut($b->author, 20),
            $b->year,
            $b->available ? 'Available' : 'Borrowed'
        );
    }
}

// ---------- Main program ----------

$library = new Library(__DIR__ . '/library.json');

while (true) {
    echo "\n=== Library Manager ===\n";
    echo "1. Add book\n";
    echo "2. List all books\n";
    echo "3. Search books\n";
    echo "4. Borrow book\n";
    echo "5. Return book\n";
    echo "6. Remove book\n";
    echo "7. Quit\n";

    switch (ask("Choose: ")) {
        case '1':
            $title  = ask("Title: ");
            $author = ask("Author: ");
            $year   = filter_var(ask("Year: "), FILTER_VALIDATE_INT);

            if ($title === '' || $author === '' || $year === false) {
                echo "Invalid input. Book not added.\n";
                break;
            }
            $book = $library->add($title, $author, $year);
            echo "Added book #{$book->id}: {$book->title}\n";
            break;

        case '2':
            printBooks($library->all());
            break;

        case '3':
            $keyword = ask("Search (title or author): ");
            printBooks($library->search($keyword));
            break;

        case '4':
            echo $library->setAvailability((int) ask("Book ID to borrow: "), false) . "\n";
            break;

        case '5':
            echo $library->setAvailability((int) ask("Book ID to return: "), true) . "\n";
            break;

        case '6':
            $id = (int) ask("Book ID to remove: ");
            echo $library->remove($id) ? "Book removed.\n" : "Book not found.\n";
            break;

        case '7':
            echo "Goodbye!\n";
            exit;

        default:
            echo "Invalid choice.\n";
    }
}
