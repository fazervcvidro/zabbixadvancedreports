<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Actions;

use CController;
use CControllerResponseData;
use ZabbixAdvancedReports\Includes\DatabaseManager;
use ZabbixAdvancedReports\Includes\ReportProcessor;

/**
 * AdvancedReportsCreate - Processa criação e geração de novo relatório
 * Valida dados, chama processador e gera PDF
 */
class AdvancedReportsCreate extends CController {

	/**
	 * Validate input parameters.
	 *
	 * @return bool
	 */
	protected function checkInput(): bool {
		$ret = $this->validateInput([
			'hostid' => 'required|db hosts.hostid',
			'from' => 'int32',
			'till' => 'int32'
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
		$from = (int) $this->getInput('from', time() - 86400 * 7); // Padrão: últimos 7 dias
		$till = (int) $this->getInput('till', time());

		try {
			// Valida datas
			if ($from >= $till) {
				throw new \Exception('Data inicial não pode ser maior que data final');
			}

			if (($till - $from) > 86400 * 90) {
				throw new \Exception('Relatório não pode exceder 90 dias');
			}

			$db = new DatabaseManager();

			// Obtém dados do host diretamente do banco
			$host = $db->getHostById($hostId);
			if (empty($host)) {
				throw new \Exception('Host não encontrado');
			}

			// Obtém itens do host
			$items = $db->getHostItems($hostId);

			// Processa dados do relatório
			$processor = new ReportProcessor();
			$report_data = $processor->processReport($host, $items, $from, $till);

			$this->setResponse(new CControllerResponseData($report_data));

		} catch (\Exception $e) {
			$this->setResponse(new CControllerResponseData([
				'error' => $e->getMessage(),
				'status' => 'error'
			]));
		}
	}
}
