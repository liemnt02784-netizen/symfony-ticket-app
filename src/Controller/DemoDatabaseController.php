<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Trang cho admin xem ứng dụng đang nối với CSDL nào và bên trong có những bảng gì.
// Connection được Symfony tự đưa vào (autowiring), cùng kết nối mà Doctrine ORM đang dùng.
#[IsGranted('ROLE_ADMIN')]
final class DemoDatabaseController extends AbstractController
{
    #[Route('/demo/database', name: 'app_demo_database')]
    public function index(Connection $connection): Response
    {
        $params = $connection->getParams();
        $platform = (new \ReflectionClass($connection->getDatabasePlatform()))->getShortName();

        // Câu lệnh hỏi phiên bản khác nhau tùy loại CSDL
        $versionSql = str_contains($platform, 'SQLite') ? 'SELECT sqlite_version()' : 'SELECT VERSION()';
        $version = (string) $connection->fetchOne($versionSql);

        $tables = [];
        $schema = $connection->createSchemaManager();
        $names = $schema->listTableNames();
        sort($names);
        foreach ($names as $name) {
            $quoted = $connection->quoteSingleIdentifier($name);
            $columns = array_map(static fn ($c) => $c->getObjectName()->toString(), $schema->listTableColumns($name));
            $rows = $connection->fetchAllAssociative("SELECT * FROM $quoted LIMIT 5");
            foreach ($rows as &$row) {
                foreach ($row as $k => $v) {
                    if ('password' === $k) {
                        $v = '•••••• (đã ẩn)';
                    }
                    $row[$k] = is_string($v) && mb_strlen($v) > 40 ? mb_substr($v, 0, 40).'…' : $v;
                }
            }
            unset($row);

            $tables[] = [
                'name' => $name,
                'count' => (int) $connection->fetchOne("SELECT COUNT(*) FROM $quoted"),
                'columns' => $columns,
                'rows' => $rows,
            ];
        }

        $isSqlite = str_contains($platform, 'SQLite');

        return $this->render('demo/database.html.twig', [
            'engine' => $isSqlite ? 'SQLite' : (str_contains($version, 'MariaDB') ? 'MariaDB' : 'MySQL'),
            'driver' => $params['driver'] ?? '?',
            'platform' => $platform,
            'version' => $version,
            'location' => $isSqlite ? ($params['path'] ?? '?') : (($params['host'] ?? '?').':'.($params['port'] ?? '?')),
            'dbname' => $isSqlite ? basename((string) ($params['path'] ?? '')) : ($params['dbname'] ?? '?'),
            'isSqlite' => $isSqlite,
            'tables' => $tables,
        ]);
    }
}
