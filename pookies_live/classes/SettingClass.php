<?php
// business settings saved as key / value
class SettingClass extends db_class
{
    public function all(): array
    {
        return $this->fetchAll('SELECT * FROM pookies_settings ORDER BY setting_key');
    }

    public function get(string $key, string $default = ''): string
    {
        $v = $this->fetchValue('SELECT setting_value FROM pookies_settings WHERE setting_key = ?', [$key]);
        return $v === null ? $default : (string) $v;
    }

    public function set(string $key, string $value, ?string $description = null): void
    {
        $this->execute('INSERT INTO pookies_settings (setting_key, setting_value, description) VALUES (?,?,?)
                        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value, $description]);
    }
}
