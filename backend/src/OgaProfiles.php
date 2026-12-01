<?php
declare(strict_types=1);

namespace App;

final class OgaProfiles
{
    public static function publicList(): array
    {
        $stmt = Database::pdo()->query(
            "SELECT
                p.slug,
                p.full_name,
                p.title,
                p.category,
                p.photo_path,
                p.excerpt,
                p.featured,
                p.sort_order,
                p.updated_at,
                e.name AS edition_name,
                e.edition_label,
                e.year
             FROM oga_profiles p
             LEFT JOIN editions e ON e.id = p.edition_id
             WHERE p.status = 'published'
               AND (p.edition_id IS NULL OR e.status <> 'draft')
             ORDER BY p.featured DESC, p.sort_order ASC, p.full_name ASC"
        );

        return array_map(
            static fn (array $row): array => [
                'slug' => $row['slug'],
                'name' => $row['full_name'],
                'title' => $row['title'],
                'category' => $row['category'],
                'photo' => $row['photo_path'],
                'thumb' => Photos::thumbOf($row['photo_path']),
                'excerpt' => $row['excerpt'],
                'featured' => (bool) $row['featured'],
                'editionName' => $row['edition_name'],
                'editionLabel' => $row['edition_label'],
                'year' => $row['year'] === null ? null : (int) $row['year'],
                'updatedAt' => $row['updated_at'],
            ],
            $stmt->fetchAll()
        );
    }

    public static function findPublic(string $slug): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT
                p.slug,
                p.full_name,
                p.title,
                p.category,
                p.photo_path,
                p.excerpt,
                p.biography,
                p.message,
                p.meta_title,
                p.meta_description,
                p.featured,
                p.updated_at,
                e.name AS edition_name,
                e.edition_label,
                e.year
             FROM oga_profiles p
             LEFT JOIN editions e ON e.id = p.edition_id
             WHERE p.slug = ?
               AND p.status = 'published'
               AND (p.edition_id IS NULL OR e.status <> 'draft')
             LIMIT 1"
        );

        $stmt->execute([$slug]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'slug' => $row['slug'],
            'name' => $row['full_name'],
            'title' => $row['title'],
            'category' => $row['category'],
            'photo' => $row['photo_path'],
            'thumb' => Photos::thumbOf($row['photo_path']),
            'excerpt' => $row['excerpt'],
            'biography' => $row['biography'],
            'message' => $row['message'],
            'metaTitle' => $row['meta_title'],
            'metaDescription' => $row['meta_description'],
            'featured' => (bool) $row['featured'],
            'editionName' => $row['edition_name'],
            'editionLabel' => $row['edition_label'],
            'year' => $row['year'] === null ? null : (int) $row['year'],
            'updatedAt' => $row['updated_at'],
        ];
    }
}
