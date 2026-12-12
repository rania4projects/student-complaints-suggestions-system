<?php
/*
 * Setting class
 * ----------------------------------------------------------------------
 * System settings stored in the SETTINGS table (key / value) and edited by
 * the administrator on the System Settings page:
 *
 *   college_name        shown on the login page and in the sidebar
 *   allow_registration  1 = students can register themselves, 0 = only the administrator adds students
 *   max_open_requests   most open requests one student may have (0 = no limit)
 */
class Setting extends Model
{
    // Allowed keys and their default values. Any other key is ignored.
    public const DEFAULTS = [
        'college_name' => 'Yanbu Industrial College',
        'allow_registration' => '1',
        'max_open_requests' => '0',
    ];

    // READ: every setting as key => value (defaults fill any missing row).
    public function all(): array
    {
        $stmt = $this->pdo->prepare('SELECT SettingKey, SettingValue FROM SETTINGS');  // Step 2
        $stmt->execute();                                                              // Step 4

        $settings = self::DEFAULTS;
        foreach ($stmt->fetchAll() as $row) {
            if (array_key_exists($row['SettingKey'], $settings)) {
                $settings[$row['SettingKey']] = $row['SettingValue'];
            }
        }
        return $settings;
    }

    public function get(string $key): string
    {
        return $this->all()[$key] ?? '';
    }

    // Settings that anyone may see (used by the login page before sign-in).
    public function publicSettings(): array
    {
        $all = $this->all();
        return [
            'collegeName' => $all['college_name'],
            'allowRegistration' => $all['allow_registration'] === '1',
        ];
    }

    public function registrationAllowed(): bool
    {
        return $this->get('allow_registration') === '1';
    }

    public function maxOpenRequests(): int
    {
        return (int) $this->get('max_open_requests');
    }

    // UPDATE: save one setting (insert the row if it does not exist yet).
    public function set(string $key, string $value): void
    {
        if (!array_key_exists($key, self::DEFAULTS)) {
            throw new InvalidArgumentException('Unknown setting.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO SETTINGS (SettingKey, SettingValue) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE SettingValue = VALUES(SettingValue)'
        );                                                    // Step 2
        $stmt->bindValue(':key', $key, PDO::PARAM_STR);       // Step 3
        $stmt->bindValue(':value', $value, PDO::PARAM_STR);
        $stmt->execute();                                     // Step 4
    }
}
