<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Includes;

use PDO;
use PDOException;

/**
 * DatabaseManager - Acessa dados do Zabbix diretamente do banco de dados
 * Usa as mesmas configurações do zabbix_server.conf
 */
class DatabaseManager {

	private PDO $db;
	private string $dbType; // 'mysql' ou 'postgresql'

	/**
	 * Conecta ao banco de dados do Zabbix
	 * As credenciais são obtidas de /etc/zabbix/zabbix_server.conf
	 */
	public function __construct(string $dbHost, string $dbName, string $dbUser, string $dbPassword, string $dbType = 'mysql') {
		$this->dbType = $dbType;

		try {
			if ($dbType === 'postgresql') {
				$dsn = "pgsql:host={$dbHost};dbname={$dbName};user={$dbUser};password={$dbPassword}";
			} else {
				$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
			}

			$this->db = new PDO($dsn, $dbUser, $dbPassword, [
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_PERSISTENT => false
			]);
		} catch (PDOException $e) {
			throw new \Exception("Erro ao conectar ao banco de dados Zabbix: " . $e->getMessage());
		}
	}

	/**
	 * Obtém todos os hosts
	 */
	public function getHosts(int $limit = 100, int $offset = 0): array {
		$query = "
			SELECT DISTINCT
				h.hostid,
				h.host,
				h.name,
				h.status,
				COUNT(DISTINCT i.itemid) as item_count
			FROM hosts h
			LEFT JOIN items i ON h.hostid = i.hostid AND i.flags != 1
			WHERE h.status IN (0, 1)
			GROUP BY h.hostid, h.host, h.name, h.status
			ORDER BY h.name ASC
			LIMIT {$limit} OFFSET {$offset}
		";

		$stmt = $this->db->query($query);
		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Obtém um host específico
	 */
	public function getHost(string $hostId): ?array {
		$query = "
			SELECT
				h.hostid,
				h.host,
				h.name,
				h.status,
				h.description,
				COUNT(DISTINCT i.itemid) as item_count
			FROM hosts h
			LEFT JOIN items i ON h.hostid = i.hostid AND i.flags != 1
			WHERE h.hostid = :hostid
			GROUP BY h.hostid, h.host, h.name, h.status, h.description
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute(['hostid' => $hostId]);
		$result = $stmt->fetch();

		return $result ?: null;
	}

	/**
	 * Obtém itens (sensores/métricas) de um host
	 */
	public function getHostItems(string $hostId, int $limit = 1000): array {
		$query = "
			SELECT
				i.itemid,
				i.hostid,
				i.key_,
				i.name,
				i.type,
				i.value_type,
				i.status,
				i.delay,
				i.units,
				i.lastclock,
				i.lastvalue
			FROM items i
			WHERE i.hostid = :hostid
			AND i.flags != 1
			AND i.status = 0
			ORDER BY i.name ASC
			LIMIT {$limit}
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute(['hostid' => $hostId]);
		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Obtém histórico de um item em um período
	 */
	public function getItemHistory(string $itemId, int $timeFrom, int $timeTill, int $limit = 1000): array {
		// Define a tabela correta baseado no tipo (history ou history_uint)
		$query = "
			SELECT
				clock as timestamp,
				value,
				ns
			FROM history
			WHERE itemid = :itemid
			AND clock BETWEEN :time_from AND :time_till
			ORDER BY clock ASC
			LIMIT {$limit}
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute([
			'itemid' => $itemId,
			'time_from' => $timeFrom,
			'time_till' => $timeTill
		]);

		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Obtém eventos de um host em um período
	 */
	public function getHostEvents(string $hostId, int $timeFrom, int $timeTill, int $limit = 500): array {
		$query = "
			SELECT
				e.eventid,
				e.clock as timestamp,
				e.value,
				e.severity,
				t.description,
				t.triggerid
			FROM events e
			JOIN triggers t ON e.objectid = t.triggerid
			WHERE t.hostid = :hostid
			AND e.clock BETWEEN :time_from AND :time_till
			AND e.object = 0
			AND e.source = 0
			ORDER BY e.clock DESC
			LIMIT {$limit}
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute([
			'hostid' => $hostId,
			'time_from' => $timeFrom,
			'time_till' => $timeTill
		]);

		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Obtém problemas ativos de um host
	 */
	public function getHostProblems(string $hostId, ?int $severity = null): array {
		$baseQuery = "
			SELECT
				p.problemid,
				p.clock as timestamp,
				p.severity,
				t.description,
				t.triggerid,
				COUNT(e.eventid) as event_count
			FROM problem p
			JOIN triggers t ON p.objectid = t.triggerid
			LEFT JOIN events e ON p.problemid = e.problemid
			WHERE t.hostid = :hostid
			AND p.source = 0
			AND p.object = 0
		";

		if ($severity !== null) {
			$baseQuery .= " AND p.severity >= :severity";
		}

		$baseQuery .= "
			GROUP BY p.problemid, p.clock, p.severity, t.description, t.triggerid
			ORDER BY p.clock DESC
			LIMIT 500
		";

		$stmt = $this->db->prepare($baseQuery);
		$params = ['hostid' => $hostId];
		if ($severity !== null) {
			$params['severity'] = $severity;
		}
		$stmt->execute($params);

		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Obtém tendências (dados agregados) de um item
	 */
	public function getItemTrends(string $itemId, int $timeFrom, int $timeTill, int $limit = 1000): array {
		$query = "
			SELECT
				clock as timestamp,
				num as value_count,
				value_min as min_value,
				value_avg as avg_value,
				value_max as max_value
			FROM trends
			WHERE itemid = :itemid
			AND clock BETWEEN :time_from AND :time_till
			ORDER BY clock ASC
			LIMIT {$limit}
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute([
			'itemid' => $itemId,
			'time_from' => $timeFrom,
			'time_till' => $timeTill
		]);

		return $stmt->fetchAll() ?: [];
	}

	/**
	 * Calcula estatísticas de disponibilidade de um host
	 */
	public function getHostAvailability(string $hostId, int $timeFrom, int $timeTill): array {
		$query = "
			SELECT
				COUNT(CASE WHEN e.value = 0 THEN 1 END) as up_count,
				COUNT(CASE WHEN e.value = 1 THEN 1 END) as down_count,
				COUNT(*) as total_events
			FROM events e
			JOIN triggers t ON e.objectid = t.triggerid
			WHERE t.hostid = :hostid
			AND e.clock BETWEEN :time_from AND :time_till
			AND e.object = 0
			AND e.source = 0
		";

		$stmt = $this->db->prepare($query);
		$stmt->execute([
			'hostid' => $hostId,
			'time_from' => $timeFrom,
			'time_till' => $timeTill
		]);

		return $stmt->fetch() ?: [
			'up_count' => 0,
			'down_count' => 0,
			'total_events' => 0
		];
	}

	/**
	 * Valida conexão com o banco
	 */
	public function testConnection(): bool {
		try {
			$this->db->query("SELECT 1");
			return true;
		} catch (PDOException $e) {
			return false;
		}
	}

	/**
	 * Retorna a conexão PDO para queries customizadas
	 */
	public function getPDO(): PDO {
		return $this->db;
	}
}
