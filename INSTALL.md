# INSTALL.md - Advanced Reports (Módulo Zabbix 7.0)

## 1. Requisitos mínimos

- Zabbix 7.0+ (frontend e server)
- PHP 7.4+ com extensões:
  - pdo
  - pdo_mysql ou pdo_pgsql (de acordo com DB)
  - mbstring
  - json
- Acesso de leitura ao código-fonte do frontend do Zabbix
- Permissão de gravação em /tmp (ou outra pasta configurada)
- TCPDF instalado (ou disponível via Zabbix frontend libs)

## 2. Estrutura do módulo

Caminho esperado:

```
/usr/share/zabbix/ui/modules/advanced_reports/
```

Conteúdo:

- `manifest.json`
- `Module.php`
- `actions/` (3 arquivos)
- `views/` (2 arquivos)
- `includes/` (ConfigManager, DatabaseManager, PdfGenerator, ReportProcessor)
- `assets/` (css/js)

## 3. Instalação passo a passo

1. Copie o módulo para o diretório de módulos do frontend:

```bash
sudo cp -r advanced_reports /usr/share/zabbix/ui/modules/
```

2. Ajuste proprietário e permissões:

```bash
sudo chown -R www-data:www-data /usr/share/zabbix/ui/modules/advanced_reports
sudo chmod -R 755 /usr/share/zabbix/ui/modules/advanced_reports
```

3. Reinicie serviços (opcional):

```bash
sudo systemctl restart zabbix-server zabbix-agent zabbix-server-mysql apache2
```

## 4. Correções Aplicadas (v1.0.0)

### Problemas Identificados nos Logs
Se você encontrar erros como:
```
PHP Fatal error: Declaration of AdvancedReports\Module::onTerminate(): void must be compatible with Zabbix\Core\CModule::onTerminate(CController $action): void
```

### Solução Aplicada
Esta versão já inclui todas as correções necessárias:

1. **Assinaturas de Métodos Corrigidas**: Os métodos `onBeforeAction()` e `onTerminate()` na classe `Module.php` agora incluem o parâmetro obrigatório `CController $action`.

2. **Namespace Ajustado**: O namespace foi alterado de `AdvancedReports` para `ZabbixAdvancedReports` para corresponder ao nome do diretório de instalação.

3. **ID do Módulo**: O `id` no `manifest.json` foi alterado para `zabbixadvancedreports` para corresponder ao diretório de instalação.

### Para Aplicar Correções em Instalação Existente
Se você já tem o módulo instalado e está enfrentando erros:

1. Faça backup do módulo atual:
```bash
sudo cp -r /usr/share/zabbix/modules/zabbixadvancedreports /usr/share/zabbix/modules/zabbixadvancedreports.backup
```

2. Substitua os arquivos corrigidos:
```bash
sudo cp -r /path/to/advanced_reports_fixed/* /usr/share/zabbix/modules/zabbixadvancedreports/
```

3. Ajuste permissões:
```bash
sudo chown -R www-data:www-data /usr/share/zabbix/modules/zabbixadvancedreports
```

4. Reinicie o Apache/PHP-FPM:
```bash
sudo systemctl restart apache2
# ou
sudo systemctl restart php-fpm
```

4. Habilitar módulo no frontend:

- Acesse `Administração` → `Plugins` (ou equivalente)
- Clique em `Scan directory` (Escanear diretório)
- Habilite `Advanced Reports`

5. Acesse o menu:

- Menu > Advanced Reports

## 4. Configuração

O módulo lê automaticamente `zabbix_server.conf` de `/etc/zabbix/zabbix_server.conf`.

Se o arquivo estiver em local diferente, abra `includes/ConfigManager.php` e ajuste o caminho:

```php
$config = new ConfigManager('/caminho/customizado/zabbix_server.conf');
```

## 5. Teste básico

1. Acesse a UI do módulo
2. Selecione um host
3. Informe período de até 90 dias
4. Clique em "Gerar Relatório"
5. Clique em "Baixar PDF"

## 6. Solução de problemas

- Módulo não aparece:
  - Verifique /usr/share/zabbix/ui/modules/advanced_reports/manifest.json
  - Verifique permissões
  - Limpe cache do frontend (logout/login)

- Erro TCPDF:
  - Confirme a existência de `tcpdf.php` em:
    - `/usr/share/zabbix/share/php/reporting/tcpdf.php`
    - `vendor/tcpdf/tcpdf.php`

- Erro DB:
  - Verifique credenciais em `zabbix_server.conf`:
    - DBHost, DBName, DBUser, DBPassword, DBPort
  - Teste conexão manual com `psql` ou `mysql`.

## 7. Dicas de produção

- Use caminhos de arquivo seguros (não `tmp` em ambientes isolados)
- Considere criar `report_output_dir` com permissão restrita
- Implemente caching de relatório se gerar repetido

## 8. Contato

Para suporte ou melhorias, abra issue no repositório e descreva:
- Versão Zabbix
- Versão módulo
- Logs de erro (`/var/log/zabbix/zabbix_server.log`)

---

> Nota: O módulo foi planejado para ser 100% integrado no frontend do Zabbix sem dependência de API HTTP externa. O acesso é feito diretamente via banco de dados e sessão do Zabbix.
