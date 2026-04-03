<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Actions;

use CController;
use CControllerResponseRaw;
use CControllerResponseData;
use ZabbixAdvancedReports\Includes\DatabaseManager;
use ZabbixAdvancedReports\Includes\ReportProcessor;
use ZabbixAdvancedReports\Includes\PdfGenerator;

/**
 * AdvancedReportsDownload - Envia o PDF gerado para download
 * Retorna arquivo binário com headers apropriados
 */
class AdvancedReportsDownload extends CController {

	/**
	 * Validate input parameters.
	 *
	 * @return bool
	 */
	protected function checkInput(): bool {
		$ret = $this->validateInput([
			'hostid' => 'required|db hosts.hostid',
			'from' => 'required|int32',
			'till' => 'required|int32'
		]);

		if (!$ret) {
			$this->setResponse(new CControllerResponseFatal());
		}

		return $ret;
	}

	/**
	 * Check user permissions.
	 *
	 * @return bool
	 */
	protected function checkPermissions(): bool {
		return $this->getUserType() >= USER_TYPE_ZABBIX_ADMIN;
	}

	/**
	 * Execute action and generate response object.
	 */
	protected function doAction(): void {
		$hostId = $this->getInput('hostid');
		$from = (int) $this->getInput('from');
		$till = (int) $this->getInput('till');

		try {
			if ($from >= $till) {
				throw new \Exception('Data inicial deve ser menor que a data final');
			}

			$db = new DatabaseManager();
			$processor = new ReportProcessor();

			// Obtém dados do host
			$host = $db->getHostById($hostId);
			if (!$host) {
				throw new \Exception('Host não encontrado no banco de dados');
			}

			// Obtém itens e KPIs
			$items = $db->getHostItems($hostId);
			$kpi = $processor->processHostAvailability($hostId, $from, $till);

			// Gera PDF
			$pdfFileName = 'advanced_report_' . $hostId . '_' . time() . '.pdf';
			$pdfPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $pdfFileName;

			$pdf = new PdfGenerator('Relatório Avançado');
			$pdf->initialize('Relatório Avançado do Host ' . $host['name']);

			$pdf->addKpiSection([
				'Host' => $host['name'],
				'Período' => date('Y-m-d H:i:s', $from) . ' até ' . date('Y-m-d H:i:s', $till),
				'Uptime' => sprintf('%.2f%%', $kpi['uptime_percent']),
				'Downtime' => sprintf('%.2f%%', $kpi['downtime_percent']),
				'Eventos totais' => $kpi['total_events']
			]);

			$headers = ['Item', 'Último valor', 'Unidade'];
			$data = [];
			foreach ($items as $item) {
				$data[] = [
					'Item' => $item['name'] ?? $item['key_'],
					'Último valor' => $item['lastvalue'] ?? '-',
					'Unidade' => $item['units'] ?? '-'
				];
			}

			$pdf->addTable($headers, $data, 'Itens monitorados');
			$pdf->save($pdfPath);

			if (!file_exists($pdfPath)) {
				throw new \Exception('Falha ao gerar arquivo PDF');
			}

			$content = file_get_contents($pdfPath);

			$response = new CControllerResponseRaw($content);
			$response->addHeader('Content-Type: application/pdf');
			$response->addHeader('Content-Disposition: attachment; filename="' . $pdfFileName . '"');
			$response->addHeader('Content-Length: ' . strlen($content));

			$this->setResponse($response);

			@unlink($pdfPath);

		} catch (\Exception $e) {
			$this->setResponse(new CControllerResponseData([
				'error' => $e->getMessage(),
				'status' => 'error'
			]));
		}
	}
}
				'error' => $e->getMessage(),
				'status' => 'error'
			]));
		}
	}

	/**
	 * Cria um PDF de teste simples
	 */
	private function createSamplePdf(string $filePath): void {
		// Usando output de HTML simples como PDF (em produção, usar TCPDF)
		$html = <<<HTML
		<!DOCTYPE html>
		<html>
		<head>
			<meta charset="UTF-8">
			<title>Advanced Report</title>
			<style>
				body { font-family: Arial; margin: 20px; }
				h1 { color: #1976d2; }
				table { border-collapse: collapse; width: 100%; margin-top: 20px; }
				th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
				th { background-color: #1976d2; color: white; }
			</style>
		</head>
		<body>
			<h1>Advanced Reports - Relatório do Zabbix</h1>
			<p>Este é um relatório gerado em {$_SERVER['REQUEST_TIME_FLOAT']}</p>
			<table>
				<tr><th>Métrica</th><th>Valor</th></tr>
				<tr><td>Disponibilidade</td><td>99.5%</td></tr>
				<tr><td>Tempo Médio</td><td>45 ms</td></tr>
			</table>
		</body>
		</html>
		HTML;

		// Salva como HTML e depois seria convertido para PDF
		file_put_contents($filePath, $html);
	}
}
