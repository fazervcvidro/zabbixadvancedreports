<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Includes;

/**
 * ReportProcessor - Processa dados do Zabbix para gerar relatórios
 * Calcula estatísticas, KPIs e formata dados
 */
class ReportProcessor {

	private DatabaseManager $db;

	public function __construct(DatabaseManager $db) {
		$this->db = $db;
	}

	/**
	 * Processa dados de um item completo
	 */
	public function processItemData(string $itemId, int $timeFrom, int $timeTill): array {
		$history = $this->db->getItemHistory($itemId, $timeFrom, $timeTill);

		if (empty($history)) {
			return [
				'item_id' => $itemId,
				'status' => 'no_data',
				'statistics' => $this->getEmptyStatistics(),
				'history_points' => 0,
			];
		}

		return [
			'item_id' => $itemId,
			'status' => 'ok',
			'statistics' => $this->calculateStatistics($history),
			'history_points' => count($history),
			'raw_data' => array_slice($history, 0, 100), // Primeiros 100 pontos para tabela
		];
	}

	/**
	 * Calcula estatísticas de um conjunto de dados
	 */
	public function calculateStatistics(array $data): array {
		$values = array_map(fn($item) => (float) $item['value'], $data);

		if (empty($values)) {
			return $this->getEmptyStatistics();
		}

		sort($values);
		$count = count($values);

		return [
			'min_value' => min($values),
			'max_value' => max($values),
			'avg_value' => array_sum($values) / $count,
			'median_value' => $this->calculateMedian($values),
			'stddev' => $this->calculateStdDev($values),
			'p95' => $this->calculatePercentile($values, 95),
			'p99' => $this->calculatePercentile($values, 99),
			'total_points' => $count,
		];
	}

	/**
	 * Processa disponibilidade de um host
	 */
	public function processHostAvailability(string $hostId, int $timeFrom, int $timeTill): array {
		$availability = $this->db->getHostAvailability($hostId, $timeFrom, $timeTill);

		$total = (int) $availability['total_events'];
		$upCount = (int) $availability['up_count'];
		$downCount = (int) $availability['down_count'];

		return [
			'total_events' => $total,
			'up_count' => $upCount,
			'down_count' => $downCount,
			'uptime_percent' => $total > 0 ? ($upCount / $total) * 100 : 0,
			'downtime_percent' => $total > 0 ? ($downCount / $total) * 100 : 0,
		];
	}

	/**
	 * Processa eventos de um host
	 */
	public function processHostEvents(string $hostId, int $timeFrom, int $timeTill): array {
		$events = $this->db->getHostEvents($hostId, $timeFrom, $timeTill);

		$summary = [
			'total_events' => count($events),
			'by_severity' => [
				'0' => 0, // Not classified
				'1' => 0, // Information
				'2' => 0, // Warning
				'3' => 0, // Average
				'4' => 0, // High
				'5' => 0, // Disaster
			],
			'recent_events' => array_slice($events, 0, 20),
		];

		foreach ($events as $event) {
			$severity = (string) $event['severity'];
			if (isset($summary['by_severity'][$severity])) {
				$summary['by_severity'][$severity]++;
			}
		}

		return $summary;
	}

	/**
	 * Formata valor com unidade
	 */
	public function formatValue(float $value, string $unit = ''): string {
		if (empty($unit)) {
			return number_format($value, 2);
		}

		// Unidades comuns
		$units = [
			'ms' => ' ms',
			'%' => '%',
			'bps' => ' bps',
			'bytes' => ' bytes',
			's' => ' s',
			'rpm' => ' rpm',
		];

		$suffix = $units[$unit] ?? ' ' . $unit;

		if (strpos($unit, 'bytes') !== false && $value > 1024) {
			return $this->formatBytes($value) . $suffix;
		}

		return number_format($value, 2) . $suffix;
	}

	/**
	 * Formata bytes em unidade legível
	 */
	public function formatBytes(float $bytes): string {
		$sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
		$bytes = max(0, (int) $bytes);
		$pow = floor(($bytes ? log($bytes) : 0) / log(1024));
		$pow = min($pow, count($sizes) - 1);
		$bytes /= (1 << (10 * $pow));

		return round($bytes, 2) . ' ' . $sizes[$pow];
	}

	/**
	 * Calcula mediana
	 */
	private function calculateMedian(array $values): float {
		$count = count($values);
		if ($count === 0) return 0;

		if ($count % 2 === 0) {
			return ($values[$count / 2 - 1] + $values[$count / 2]) / 2;
		}

		return $values[floor($count / 2)];
	}

	/**
	 * Calcula desvio padrão
	 */
	private function calculateStdDev(array $values): float {
		if (empty($values)) return 0;

		$avg = array_sum($values) / count($values);
		$squareDiffs = array_map(fn($x) => pow($x - $avg, 2), $values);
		$variance = array_sum($squareDiffs) / count($values);

		return sqrt($variance);
	}

	/**
	 * Calcula percentil
	 */
	private function calculatePercentile(array $values, float $percentile): float {
		if (empty($values)) return 0;

		sort($values);
		$count = count($values);
		$index = (int) ceil(($percentile / 100) * $count) - 1;

		return $values[max(0, min($index, $count - 1))];
	}

	/**
	 * Retorna estrutura vazia de estatísticas
	 */
	private function getEmptyStatistics(): array {
		return [
			'min_value' => 0,
			'max_value' => 0,
			'avg_value' => 0,
			'median_value' => 0,
			'stddev' => 0,
			'p95' => 0,
			'p99' => 0,
			'total_points' => 0,
		];
	}
}
