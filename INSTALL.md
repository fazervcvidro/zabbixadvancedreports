# INSTALAÇÃO - Advanced Reports (Módulo Zabbix 7.0)

## 📋 Problemas Identificados e Corrigidos

### Erros Críticos nos Logs:
```
PHP Fatal error: Declaration of AdvancedReports\Module::onBeforeAction(): void must be compatible with Zabbix\Core\CModule::onBeforeAction(CController $action): void
PHP Fatal error: Declaration of AdvancedReports\Module::onTerminate(): void must be compatible with Zabbix\Core\CModule::onTerminate(CController $action): void
```

### ✅ Correções Aplicadas:

1. **Assinaturas de Métodos Corrigidas**:
   - `onBeforeAction(CController $action): void`
   - `onTerminate(CController $action): void`

2. **Namespace Ajustado**:
   - `AdvancedReports` → `ZabbixAdvancedReports`

3. **ID do Módulo Corrigido**:
   - `"id": "advanced_reports"` → `"id": "zabbixadvancedreports"`

4. **Views Simplificadas**:
   - Removidas classes não existentes (`CCollapsibleUiWidget`, `CSelectOption`)
   - Uso apenas de classes básicas do Zabbix

5. **Constantes Corrigidas**:
   - `USER_TYPE_ZABBIX_USER` → `USER_TYPE_ZABBIX_ADMIN`

## 🚀 Instalação Rápida

```bash
# 1. Copiar para container
docker cp advanced_reports_final.zip zabbix-web:/tmp/

# 2. Entrar no container
docker exec -it zabbix-web bash

# 3. Aplicar correções
cd /tmp
unzip advanced_reports_final.zip -d advanced_reports_final
cp -r advanced_reports_final/* /usr/share/zabbix/modules/zabbixadvancedreports/
chown -R www-data:www-data /usr/share/zabbix/modules/zabbixadvancedreports

# 4. Reiniciar
exit
docker restart zabbix-web
```

## 🔍 Verificação

Após instalação, verifique os logs:
```bash
docker logs zabbix-web 2>&1 | Select-String -Pattern "advanced|fatal|error" | Select-Object -Last 10
```

**Resultado esperado**: Os erros de "Declaration must be compatible" devem desaparecer.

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
