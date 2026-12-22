<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Execute este script somente pelo terminal.\n");
}

require_once __DIR__ . '/../DAO/Connection.php';

if ($con->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') {
    fwrite(STDERR, "A preparação de demonstração exige LIVRARIA_DB_DRIVER=sqlite.\n");
    exit(1);
}

$schemaPath = __DIR__ . '/../database_sqlite.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    fwrite(STDERR, "Não foi possível ler database_sqlite.sql.\n");
    exit(1);
}

try {
    $con->exec($schema);

    $authors = [
        'Machado de Assis', 'Clarice Lispector', 'Jorge Amado',
        'Cecília Meireles', 'Carlos Drummond de Andrade', 'Aluísio Azevedo',
        'Graciliano Ramos', 'Paulo Freire', 'Jostein Gaarder',
        'Stephen Hawking', 'Pierluigi Piazzi', 'Robert C. Martin',
        'Aditya Bhargava', 'Eric Freeman', 'Elisabeth Robson',
        'Nilo Ney Coutinho Menezes', 'José de Alencar', 'Jane Austen'
    ];

    $authorInsert = $con->prepare('INSERT OR IGNORE INTO authors (name) VALUES (:name)');
    foreach ($authors as $author) {
        $authorInsert->execute([':name' => $author]);
    }

    $books = [
        ['Dom Casmurro', 'Romance clássico brasileiro que narra a história de Bentinho e Capitu.', 29.90, 'Romance', 4.8, 'Machado de Assis'],
        ['A Hora da Estrela', 'Romance de Clarice Lispector publicado em 1977.', 34.90, 'Ficção', 4.7, 'Clarice Lispector'],
        ['Capitães da Areia', 'Romance de Jorge Amado sobre meninos de rua em Salvador.', 32.90, 'Ficção', 4.8, 'Jorge Amado'],
        ['Romanceiro da Inconfidência', 'Poesia de Cecília Meireles sobre a Inconfidência Mineira.', 28.90, 'Ficção', 4.6, 'Cecília Meireles'],
        ['A Rosa do Povo', 'Coletânea de poemas de Carlos Drummond de Andrade.', 26.90, 'Ficção', 4.7, 'Carlos Drummond de Andrade'],
        ['O Alienista', 'Novela sobre o médico Simão Bacamarte e os limites entre razão e loucura.', 24.90, 'Ficção', 4.8, 'Machado de Assis'],
        ['Memórias Póstumas de Brás Cubas', 'Romance narrado por um personagem que conta sua vida depois da morte.', 29.90, 'Ficção', 4.9, 'Machado de Assis'],
        ['O Cortiço', 'Romance naturalista sobre a vida coletiva em um cortiço no Rio de Janeiro.', 32.90, 'Ficção', 4.6, 'Aluísio Azevedo'],
        ['Vidas Secas', 'Romance sobre uma família de retirantes que enfrenta a seca e a desigualdade.', 34.90, 'Ficção', 4.8, 'Graciliano Ramos'],
        ['Pedagogia do Oprimido', 'Obra sobre educação crítica, diálogo e emancipação.', 39.90, 'Educação', 4.9, 'Paulo Freire'],
        ['O Mundo de Sofia', 'Romance que apresenta conceitos e pensadores da história da filosofia.', 44.90, 'Educação', 4.7, 'Jostein Gaarder'],
        ['Uma Breve História do Tempo', 'Introdução a questões sobre universo, espaço, tempo e cosmologia.', 49.90, 'Educação', 4.8, 'Stephen Hawking'],
        ['Aprendendo Inteligência', 'Livro de divulgação sobre hábitos de estudo e aprendizagem.', 35.90, 'Educação', 4.5, 'Pierluigi Piazzi'],
        ['Código Limpo', 'Princípios e práticas para escrever e manter código de qualidade.', 59.90, 'Tecnologia', 4.9, 'Robert C. Martin'],
        ['Entendendo Algoritmos', 'Introdução visual a algoritmos e estruturas de dados.', 54.90, 'Tecnologia', 4.8, 'Aditya Bhargava'],
        ['Use a Cabeça! HTML e CSS', 'Material introdutório sobre páginas web com HTML e CSS.', 69.90, 'Tecnologia', 4.6, 'Eric Freeman'],
        ['Introdução à Programação com Python', 'Fundamentos da programação utilizando Python.', 49.90, 'Tecnologia', 4.7, 'Nilo Ney Coutinho Menezes'],
        ['Senhora', 'Romance de José de Alencar sobre relações sociais e casamento.', 27.90, 'Romance', 4.6, 'José de Alencar'],
        ['Iracema', 'Romance indianista de José de Alencar.', 25.90, 'Romance', 4.5, 'José de Alencar'],
        ['Orgulho e Preconceito', 'Romance de Jane Austen sobre Elizabeth Bennet e convenções sociais.', 31.90, 'Romance', 4.9, 'Jane Austen'],
    ];

    $bookInsert = $con->prepare(
        'INSERT INTO books (title, description, price, category, rating)
         SELECT :title, :description, :price, :category, :rating
         WHERE NOT EXISTS (SELECT 1 FROM books WHERE title = :title_check)'
    );
    $linkInsert = $con->prepare(
        'INSERT OR IGNORE INTO book_author (id_book, id_author)
         SELECT b.id, a.id FROM books b, authors a
         WHERE b.title = :title AND a.name = :author'
    );

    foreach ($books as [$title, $description, $price, $category, $rating, $author]) {
        $bookInsert->execute([
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':category' => $category,
            ':rating' => $rating,
            ':title_check' => $title,
        ]);
        $linkInsert->execute([':title' => $title, ':author' => $author]);
    }

    $demoUsers = [
        ['Administrador de demonstração', 'admin@livraria.local', 'AdminDemo@123', 'SegredoDemo@123', 1],
        ['Cliente de demonstração', 'cliente@livraria.local', 'ClienteDemo@123', 'SegredoCliente@123', 0],
    ];
    $userInsert = $con->prepare(
        'INSERT OR IGNORE INTO users (name, email, password, admin, secret_psw)
         VALUES (:name, :email, :password, :admin, :secret)'
    );
    foreach ($demoUsers as [$name, $email, $password, $secret, $admin]) {
        $userInsert->execute([
            ':name' => $name,
            ':email' => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':admin' => $admin,
            ':secret' => password_hash($secret, PASSWORD_DEFAULT),
        ]);
    }

    $samplePurchase = $con->prepare(
        'INSERT OR IGNORE INTO purchases (id_book, id_user, price)
         SELECT b.id, u.id, b.price FROM books b, users u
         WHERE b.title = :title AND u.email = :email'
    );
    $samplePurchase->execute([':title' => 'Dom Casmurro', ':email' => 'cliente@livraria.local']);
    $samplePurchase->execute([':title' => 'Código Limpo', ':email' => 'cliente@livraria.local']);

    $totalBooks = (int) $con->query('SELECT COUNT(*) FROM books WHERE is_active = 1')->fetchColumn();
    $totalUsers = (int) $con->query('SELECT COUNT(*) FROM users')->fetchColumn();

    echo "Banco local preparado com sucesso.\n";
    echo "Livros ativos: {$totalBooks} | Usuários de demonstração: {$totalUsers}\n";
    echo "Admin: admin@livraria.local | Senha: AdminDemo@123 | Segredo: SegredoDemo@123\n";
    echo "Cliente: cliente@livraria.local | Senha: ClienteDemo@123 | Segredo: SegredoCliente@123\n";
    echo "Dados fictícios: nenhuma cobrança ou pagamento real é realizado.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Falha ao preparar a demonstração: " . $exception->getMessage() . "\n");
    exit(1);
}
