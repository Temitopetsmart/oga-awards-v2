<?php
declare(strict_types=1);

namespace App;

final class OgaProfilesApi
{
    private static function pdo(): \PDO
    {
        return Database::pdo();
    }

    private static function fail(string $message, int $status = 422): never
    {
        Response::error($message, $status);
    }

    private static function actor(string $permission = 'content.view'): array
    {
        $input = Request::json();
        $edition = (string) (
            $_GET['edition'] ??
            $_POST['edition'] ??
            $input['edition'] ??
            ''
        );

        return Access::require($permission, $edition);
    }

    private static function text(
        mixed $value,
        int $max,
        string $label,
        bool $required = false
    ): string {
        $value = trim((string) $value);

        if ($required && $value === '') {
            self::fail("$label is required.");
        }

        if (mb_strlen($value) > $max) {
            self::fail("$label cannot exceed $max characters.");
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
            self::fail("$label contains invalid characters.");
        }

        return $value;
    }

    private static function profile(int $id, int $editionId): array
    {
        $st = self::pdo()->prepare(
            'SELECT * FROM oga_profiles
             WHERE id = ? AND edition_id = ?
             LIMIT 1'
        );
        $st->execute([$id, $editionId]);

        $profile = $st->fetch();

        if (!$profile) {
            self::fail('Profile not found.', 404);
        }

        return $profile;
    }

    public static function list(): never
    {
        $actor = self::actor();

        $st = self::pdo()->prepare(
            'SELECT id, edition_id, slug, full_name, title, category,
                    photo_path, excerpt, biography, message,
                    meta_title, meta_description, featured,
                    sort_order, status, created_at, updated_at
             FROM oga_profiles
             WHERE edition_id = ?
             ORDER BY sort_order ASC, id DESC'
        );

        $st->execute([$actor['edition_id']]);

        Response::json([
            'ok' => true,
            'profiles' => $st->fetchAll(),
        ]);
    }

    public static function create(): never
    {
        $actor = self::actor('content.edit');
        $in = Request::json();

        $slug = strtolower(self::text(
            $in['slug'] ?? '',
            120,
            'Profile URL slug',
            true
        ));

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            self::fail('Use lowercase letters, numbers and hyphens for the URL slug.');
        }

        $name = self::text($in['full_name'] ?? '', 150, 'Full name', true);
        $title = self::text($in['title'] ?? '', 120, 'Title', true);
        $category = self::text($in['category'] ?? 'Representative', 60, 'Category');

        $status = (string) ($in['status'] ?? 'draft');

        if (!in_array($status, ['draft', 'published', 'hidden'], true)) {
            self::fail('Invalid profile status.');
        }

        $featured = !empty($in['featured']) ? 1 : 0;
        $sortOrder = (int) ($in['sort_order'] ?? 0);

        $st = self::pdo()->prepare(
            'INSERT INTO oga_profiles
                (edition_id, slug, full_name, title, category,
                 excerpt, biography, message,
                 meta_title, meta_description,
                 featured, sort_order, status,
                 created_by, updated_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        try {
            $st->execute([
                $actor['edition_id'],
                $slug,
                $name,
                $title,
                $category ?: 'Representative',
                self::text($in['excerpt'] ?? '', 500, 'Short introduction'),
                self::text($in['biography'] ?? '', 12000, 'Biography'),
                self::text($in['message'] ?? '', 12000, 'Message'),
                self::text($in['meta_title'] ?? '', 180, 'SEO title'),
                self::text($in['meta_description'] ?? '', 300, 'SEO description'),
                $featured,
                $sortOrder,
                $status,
                $actor['id'],
                $actor['id'],
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                self::fail('That profile URL slug is already in use.');
            }
            throw $e;
        }

        $id = (int) self::pdo()->lastInsertId();

        Cache::flush();

        Audit::log(
            (int) $actor['id'],
            'Created OGA profile',
            $name,
            (int) $actor['edition_id'],
            ['profile_id' => $id, 'slug' => $slug]
        );

        Response::json(['ok' => true, 'id' => $id], 201);
    }

    public static function update(int $id): never
    {
        $actor = self::actor('content.edit');
        $in = Request::json();

        $old = self::profile($id, (int) $actor['edition_id']);

        $slug = strtolower(self::text(
            $in['slug'] ?? '',
            120,
            'Profile URL slug',
            true
        ));

        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            self::fail('Use lowercase letters, numbers and hyphens for the URL slug.');
        }

        $name = self::text($in['full_name'] ?? '', 150, 'Full name', true);
        $title = self::text($in['title'] ?? '', 120, 'Title', true);
        $category = self::text($in['category'] ?? 'Representative', 60, 'Category');

        $status = (string) ($in['status'] ?? 'draft');

        if (!in_array($status, ['draft', 'published', 'hidden'], true)) {
            self::fail('Invalid profile status.');
        }

        $st = self::pdo()->prepare(
            'UPDATE oga_profiles SET
                slug = ?,
                full_name = ?,
                title = ?,
                category = ?,
                excerpt = ?,
                biography = ?,
                message = ?,
                meta_title = ?,
                meta_description = ?,
                featured = ?,
                sort_order = ?,
                status = ?,
                updated_by = ?
             WHERE id = ? AND edition_id = ?'
        );

        try {
            $st->execute([
                $slug,
                $name,
                $title,
                $category ?: 'Representative',
                self::text($in['excerpt'] ?? '', 500, 'Short introduction'),
                self::text($in['biography'] ?? '', 12000, 'Biography'),
                self::text($in['message'] ?? '', 12000, 'Message'),
                self::text($in['meta_title'] ?? '', 180, 'SEO title'),
                self::text($in['meta_description'] ?? '', 300, 'SEO description'),
                !empty($in['featured']) ? 1 : 0,
                (int) ($in['sort_order'] ?? 0),
                $status,
                $actor['id'],
                $id,
                $actor['edition_id'],
            ]);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                self::fail('That profile URL slug is already in use.');
            }
            throw $e;
        }

        Cache::flush();

        Audit::log(
            (int) $actor['id'],
            'Updated OGA profile',
            $name,
            (int) $actor['edition_id'],
            ['profile_id' => $id, 'previous_slug' => $old['slug'], 'slug' => $slug]
        );

        Response::json(['ok' => true]);
    }

    public static function uploadPhoto(int $id): never
    {
        $actor = self::actor('content.edit');

        $profile = self::profile($id, (int) $actor['edition_id']);

        $path = Photos::save(
            $_FILES['photo'] ?? [],
            'oga-people'
        );

        self::pdo()->prepare(
            'UPDATE oga_profiles
             SET photo_path = ?, updated_by = ?
             WHERE id = ? AND edition_id = ?'
        )->execute([
            $path,
            $actor['id'],
            $id,
            $actor['edition_id'],
        ]);

        Photos::delete($profile['photo_path']);

        Cache::flush();

        Audit::log(
            (int) $actor['id'],
            'Uploaded OGA profile photo',
            $profile['full_name'],
            (int) $actor['edition_id'],
            ['profile_id' => $id]
        );

        Response::json([
            'ok' => true,
            'photo_path' => $path,
            'thumb' => Photos::thumbOf($path),
        ]);
    }

    public static function delete(int $id): never
    {
        $actor = self::actor('content.edit');

        $profile = self::profile($id, (int) $actor['edition_id']);

        self::pdo()->prepare(
            'DELETE FROM oga_profiles
             WHERE id = ? AND edition_id = ?'
        )->execute([$id, $actor['edition_id']]);

        Photos::delete($profile['photo_path']);

        Cache::flush();

        Audit::log(
            (int) $actor['id'],
            'Deleted OGA profile',
            $profile['full_name'],
            (int) $actor['edition_id'],
            ['profile_id' => $id]
        );

        Response::json(['ok' => true]);
    }
}
