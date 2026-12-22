<?php

class BookDTO
{
    private $con;

    public function __construct(PDO $pDO)
    {
        $this->con = $pDO;
    }

    private function storeUpload($upload, $kind)
    {
        if (!$upload || !isset($upload['error']) || $upload['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (!isset($upload['tmp_name'], $upload['name'], $upload['size'])
            || $upload['error'] !== UPLOAD_ERR_OK
            || !is_uploaded_file($upload['tmp_name'])
            || !is_int($upload['size']) && !ctype_digit((string) $upload['size'])) {
            throw new RuntimeException('Falha no envio do arquivo.');
        }

        $limits = [
            'image' => [
                'dir' => __DIR__ . '/../assets/images/',
                'max' => 2 * 1024 * 1024,
                'types' => [
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png',
                    'gif' => 'image/gif',
                ],
            ],
            // PDFs are stored outside the public document root.
            'pdf' => [
                'dir' => dirname(__DIR__, 2) . '/private_uploads/pdfs/',
                'max' => 20 * 1024 * 1024,
                'types' => ['pdf' => 'application/pdf'],
            ],
        ];

        if (!isset($limits[$kind])) {
            throw new InvalidArgumentException('Tipo de arquivo não permitido.');
        }

        $config = $limits[$kind];
        $extension = strtolower(pathinfo(basename((string) $upload['name']), PATHINFO_EXTENSION));
        $size = (int) $upload['size'];

        if (!isset($config['types'][$extension]) || $size < 1 || $size > $config['max']) {
            throw new RuntimeException('Arquivo inválido ou acima do tamanho permitido.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($upload['tmp_name']);

        if ($detectedMime !== $config['types'][$extension]) {
            throw new RuntimeException('O conteúdo do arquivo não corresponde ao formato permitido.');
        }

        if ($kind === 'image') {
            $imageInfo = @getimagesize($upload['tmp_name']);
            if ($imageInfo === false || ($imageInfo['mime'] ?? '') !== $config['types'][$extension]) {
                throw new RuntimeException('O arquivo enviado não é uma imagem válida.');
            }
        } else {
            $handle = fopen($upload['tmp_name'], 'rb');
            $signature = $handle ? fread($handle, 5) : '';
            if ($handle) {
                fclose($handle);
            }
            if ($signature !== '%PDF-') {
                throw new RuntimeException('O arquivo enviado não é um PDF válido.');
            }
        }

        if (!is_dir($config['dir']) && !mkdir($config['dir'], 0750, true) && !is_dir($config['dir'])) {
            throw new RuntimeException('Não foi possível preparar o armazenamento de arquivos.');
        }
        if (!is_writable($config['dir'])) {
            throw new RuntimeException('O armazenamento de arquivos não está disponível.');
        }

        $filename = $kind . '_' . bin2hex(random_bytes(16)) . '.' . $extension;
        if (!move_uploaded_file($upload['tmp_name'], $config['dir'] . $filename)) {
            throw new RuntimeException('Não foi possível salvar o arquivo enviado.');
        }

        return $filename;
    }

    public function addBook($title, $description, $price, $isbn, $imageFile = null, $filePdf = null, $category = 'Ficção', $rating = 5.0)
    {
        $image = $this->storeUpload($imageFile, 'image');
        $pdf = $this->storeUpload($filePdf, 'pdf');
        $sql = "INSERT INTO books (title, description, price, isbn, image, file, category, rating)
                VALUES (:title, :description, :price, :isbn, :image, :file, :category, :rating)";
        $stmt = $this->con->prepare($sql);
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':isbn' => $isbn ?: null,
            ':image' => $image,
            ':file' => $pdf,
            ':category' => $category,
            ':rating' => $rating,
        ]);
    }

    public function getAllActiveBooks()
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') AS author
                FROM 
                    books
                LEFT JOIN 
                    book_author ON books.id = book_author.id_book
                LEFT JOIN 
                    authors ON book_author.id_author = authors.id
                WHERE 
                    books.is_active = 1
                GROUP BY 
                    books.id;
                ";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }

    public function getAllActiveBooksWhoutAuthors()
    {
        $sql = "SELECT * FROM books WHERE is_active = 1";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }

    public function getAllBooks()
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') as author
                FROM 
                    books
                LEFT JOIN 
                    book_author ON book_author.id_book = books.id
                LEFT JOIN 
                    authors ON book_author.id_author = authors.id
                GROUP BY 
                    books.id;";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }
    public function getBookById($id)
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') as author
                FROM 
                    books
                LEFT JOIN 
                    book_author ON book_author.id_book = books.id
                LEFT JOIN 
                    authors ON book_author.id_author = authors.id
                WHERE 
                    books.id = :id AND books.is_active = 1
                GROUP BY 
                    books.id;";
        $stmt = $this->con->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        return $book;
    }
    public function getAllBooksByUserId($id)
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') AS author
                FROM 
                    purchases
                INNER JOIN 
                    books ON purchases.id_book = books.id
                LEFT JOIN 
                    book_author ON books.id = book_author.id_book
                LEFT JOIN 
                    authors ON book_author.id_author = authors.id
                WHERE 
                    purchases.id_user = :id 
                    AND books.is_active = 1
                GROUP BY 
                    books.id;
                ";
        $stmt = $this->con->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }

    public function getAllBooksByUserIdLikeTitle($id, $title)
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') AS author
                FROM 
                    purchases
                INNER JOIN 
                    books ON purchases.id_book = books.id
                LEFT JOIN 
                    book_author ON books.id = book_author.id_book
                LEFT JOIN 
                    authors ON book_author.id_author = authors.id
                WHERE 
                    purchases.id_user = :id 
                    AND books.is_active = 1 
                    AND books.title LIKE :title
                GROUP BY 
                    books.id;
                ";
        $stmt = $this->con->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindValue(':title', '%' . $title . '%');
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }

    public function deleteBook($id)
    {
        $sql = "UPDATE books SET is_active = 0 WHERE id = :id";
        $stmt = $this->con->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
    }
    public function updateBook($id, $title, $description, $price, $isbn, $imageFile = null, $filePdf = null, $category = 'Ficção', $rating = 5.0)
    {
        $image = $this->storeUpload($imageFile, 'image');
        $pdf = $this->storeUpload($filePdf, 'pdf');
        $sql = "UPDATE books SET title = :title, description = :description, price = :price,
                isbn = :isbn, category = :category, rating = :rating";
        if ($image !== null) $sql .= ", image = :image";
        if ($pdf !== null) $sql .= ", file = :file";
        $sql .= " WHERE id = :id";
        $stmt = $this->con->prepare($sql);
        $params = [
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':isbn' => $isbn ?: null,
            ':category' => $category,
            ':rating' => $rating,
            ':id' => $id,
        ];
        if ($image !== null) $params[':image'] = $image;
        if ($pdf !== null) $params[':file'] = $pdf;
        $stmt->execute($params);
    }

    public function getBookLikeTitle($title)
    {
        $sql = "SELECT 
                    books.*,
                    COALESCE(GROUP_CONCAT(authors.name SEPARATOR ', '), 'Autor desconhecido') as author
                FROM books
                LEFT JOIN book_author ON book_author.id_book = books.id
                LEFT JOIN authors ON book_author.id_author = authors.id
                WHERE books.title LIKE :title AND books.is_active = 1
                GROUP BY 
                    books.id;";
        $stmt = $this->con->prepare($sql);
        $stmt->bindValue(':title', '%' . $title . '%');
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }
    public function isBookUser($id, $id_user)
    {
        $sql = "SELECT * FROM purchases WHERE id_book = :id AND id_user = :id_user";
        $stmt = $this->con->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->bindParam(':id_user', $id_user);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function getAllPurchasedBooks()
    {
        $sql = "SELECT 
            books.title AS book_title,
            users.name AS user_name,
            purchases.date,
            purchases.price
        FROM 
            purchases
        INNER JOIN 
            books ON purchases.id_book = books.id
        INNER JOIN 
            users ON purchases.id_user = users.id
        ORDER BY 
            purchases.date DESC;
        ";
        $stmt = $this->con->prepare($sql);
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $books;
    }
}
