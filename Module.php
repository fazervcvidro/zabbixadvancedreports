<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports;

use Zabbix\Core\CModule;
use CController;

class Module extends CModule {

    public function init(): void {
        // Usar string completa ao invés de ::class
        $this->addAction('advanced_reports', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsView'
        ]);

        $this->addAction('advanced_reports.create', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsCreate'
        ]);

        $this->addAction('advanced_reports.download', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsDownload'
        ]);
    }

    // Corrigir assinatura - parâmetro obrigatório
    public function onBeforeAction(CController $action): void {
        // Método chamado antes de cada action do módulo
        return;
    }

    // Adicionar este método opcional
    public function onAfterAction(CController $action): void {
        return;
    }

    // Corrigir assinatura - parâmetro obrigatório
    public function onTerminate(CController $action): void {
        return;
    }
}