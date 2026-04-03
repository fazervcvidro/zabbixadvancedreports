<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Includes;

/**
 * ConfigManager - Lê configurações do zabbix_server.conf
 * Evita duplicação de configurações
 */
class ConfigManager {

	private array $config = [];
	private string $configPath;

	/**
	 * Carrega configurações do zabbix_server.conf
	 */
	public function __construct(string $configPath = '/etc/zabbix/zabbix_server.conf') {
		$this->configPath = $configPath;
		$this->loadConfig();
	}

	/**
	 * Parse do arquivo de configuração
	 */
	private function loadConfig(): void {
		if (!file_exists($this->configPath)) {
			throw new \Exception("Arquivo de configuração não encontrado: {$this->configPath}");
		}

		$lines = file($this->configPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

		foreach ($lines as $line) {
			$line = trim($line);

			// Ignora comentários
			if (empty($line) || strpos($line, '#') === 0) {
				continue;
			}

			// Parse da linha: KEY=VALUE
			if (strpos($line, '=') !== false) {
				[$key, $value] = explode('=', $line, 2);
				$key = trim($key);
				$value = trim($value);

				// Remove aspas se existirem
				$value = trim($value, "\"'");

				$this->config[$key] = $value;
			}
		}
	}

	/**
	 * Obtém um valor de configuração
	 */
	public function get(string $key, mixed $default = null): mixed {
		return $this->config[$key] ?? $default;
	}

	/**
	 * Obtém credenciais do banco de dados
	 */
	public function getDatabaseConfig(): array {
		return [
			'DBHost' => $this->get('DBHost', 'localhost'),
			'DBName' => $this->get('DBName', 'zabbix'),
			'DBUser' => $this->get('DBUser', 'zabbix'),
			'DBPassword' => $this->get('DBPassword', ''),
			'DBPort' => (int) $this->get('DBPort', 5432),
		];
	}

	/**
	 * Obtém tipo do banco de dados
	 */
	public function getDatabaseType(): string {
		// Detecta pelo DBPort padrão ou pela configuração
		$dbPort = (int) $this->get('DBPort', 5432);
		return ($dbPort === 3306 || $dbPort === 33060) ? 'mysql' : 'postgresql';
	}

	/**
	 * Obtém configurações para relatórios
	 */
	public function getReportConfig(): array {
		return [
			'LogFile' => $this->get('LogFile', '/var/log/zabbix/zabbix_server.log'),
			'PidFile' => $this->get('PidFile', '/var/run/zabbix/zabbix_server.pid'),
			'DebugLevel' => (int) $this->get('DebugLevel', 3),
		];
	}

	/**
	 * Retorna todas as configurações
	 */
	public function getAll(): array {
		return $this->config;
	}
}
