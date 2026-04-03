<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports\Actions;

use CController;
use CControllerResponseData;
use ZabbixAdvancedReports\Includes\DatabaseManager;

/**
 * AdvancedReportsView - Exibe a interface principal de relatórios
 * Mostra lista de hosts e opções para gerar relatórios
 */
class AdvancedReportsView extends CController {

	/**
	 * Validate input parameters.
	 *
	 * @return bool
	 */
	protected function checkInput(): bool {
		return true; // No input validation needed for main view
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
		$db = new DatabaseManager();

		// Obtém lista de hosts diretamente do banco
		$hosts = $db->getHosts();

		$data = [
			'hosts' => $hosts,
			'page_total' => count($hosts),
			'title' => 'Advanced Reports - Gerador de Relatórios',
		];

		$this->setResponse(new CControllerResponseData($data));
	}
}
