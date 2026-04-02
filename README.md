# Advanced Reports - Módulo Zabbix 7.0

Módulo oficial de Zabbix para geração de relatórios avançados em PDF, diretamente integrado no frontend do Zabbix.

## 🎯 Características

- **Integração Nativa**: Funciona como módulo PHP do frontend do Zabbix (não requer API externa)
- **Configurações Compartilhadas**: Usa `zabbix_server.conf` — não duplica credenciais
- **Geração de PDF**: Relatórios em PDF com layout profissional
- **Dados em Tempo Real**: Acesso direto ao banco de dados do Zabbix
- **Interface Web**: Dashboard intuitivo no frontend
- **Relatórios Customizáveis**: Período, hosts, itens selecionáveis
- **Sem Dependências Externas**: Usa apenas Zabbix nativo + PHP padrão

## 📋 Requisitos

- **Zabbix**: 7.0 ou superior
- **PHP**: 7.4+ (padrão do Zabbix)
- **Banco de Dados**: PostgreSQL ou MySQL (já usado pelo Zabbix)
- **Plugins**: TCPDF (usuário, implementação alternativa disponível)

## 📦 Instalação

### 1. Clonar o módulo

```bash
cd /usr/share/zabbix/ui/modules
git clone https://github.com/seu-usuario/advanced_reports.git
# ou copiar a pasta manualmente
```

### 2. Permissões de arquivo

```bash
sudo chown -R www-data:www-data /usr/share/zabbix/ui/modules/advanced_reports
sudo chmod -R 755 /usr/share/zabbix/ui/modules/advanced_reports
```

### 3. Registrar módulo no Zabbix

1. Abra **Administração > Plugins** (ou **Plugins** dependendo da versão)
2. Clique em **Scan directory** (ou **Escanear diretório**)
3. Localize `advanced_reports` na lista e clique em **Habilitar**

### 4. Verificar instalação

1. Vá para **Menu > Advanced Reports** (ou procure no menu principal)
2. Se vir a interface de seleção de host, está funcionando! ✅

## 🔧 Configuração

### Arquivo de configuração do Zabbix

O módulo lê automaticamente:

- `DBHost` - Host do banco de dados
- `DBName` - Nome do banco
- `DBUser` - Usuário do banco
- `DBPassword` - Senha do banco
- `LogFile` - Arquivo de log

**Você não precisa fazer nada!** O módulo detecta automaticamente que tipo de banco (MySQL/PostgreSQL) está usando.

## 🚀 Uso

1. **Acesse o módulo**
   - Menu > Advanced Reports

2. **Selecione um host**
   - Escolha na dropdown o host que deseja monitorar

3. **Defina o período**
   - Data inicial e data final (máximo 90 dias)

4. **Gere o relatório**
   - Clique em "Gerar Relatório"

5. **Baixe em PDF**
   - Clique em "Baixar PDF" quando gerado

## 📊 O que está incluído

### Estrutura de pastas

```
advanced_reports/
├── manifest.json              # Metadados do módulo
├── Module.php                 # Inicialização
├── actions/
│   ├── AdvancedReportsView.php      # Lista de hosts
│   ├── AdvancedReportsCreate.php    # Gera relatório
│   └── AdvancedReportsDownload.php  # Download do PDF
├── views/
│   ├── advanced_reports.view.php    # Interface principal
│   └── advanced_reports.create.php  # Resultado do relatório
├── includes/
│   ├── DatabaseManager.php    # Acesso ao banco
│   ├── ConfigManager.php      # Lê zabbix_server.conf
│   ├── PdfGenerator.php       # Gera PDFs
│   └── ReportProcessor.php    # Processa dados
└── assets/
    ├── css/advanced_reports.css
    └── js/advanced_reports.js
```

### Classes principais

#### `DatabaseManager`
Acessa dados do Zabbix diretamente do banco:
- `getHosts()` - Lista hosts monitorizados
- `getHostItems()` - Obtém sensores de um host
- `getItemHistory()` - Histórico de um item
- `getHostEvents()` - Eventos do host
- `getHostAvailability()` - Calc. disponibilidade

#### `ConfigManager`
Lê configurações do `zabbix_server.conf`:
- `getDatabaseConfig()` - Credenciais do banco
- `getDatabaseType()` - Tipo (MySQL/PostgreSQL)

#### `ReportProcessor`
Processa dados estatísticos:
- `processItemData()` - Calcula stats de um item
- `calculateStatistics()` - Min/max/avg/percentis
- `processHostAvailability()` - % uptime/downtime
- `formatValue()` - Formata com unidades

#### `PdfGenerator`
Gera arquivos PDF:
- `initialize()` - Cria novo PDF
- `addTable()` - Adiciona tabela
- `addKpiSection()` - Seção de KPIs
- `save()` - Salva em arquivo

## 🔍 Solução de Problemas

### Módulo não aparece após instalação

1. Verifique se a pasta está em `/usr/share/zabbix/ui/modules/advanced_reports`
2. Verifique permissões: `ls -la /usr/share/zabbix/ui/modules/advanced_reports/manifest.json`
3. Limpe cache do Zabbix: vá em **Admin > Maintenance** e clique em **Clear cache**
4. Faça logout e login novamente

### Erro de conexão ao banco

O módulo procura `zabbix_server.conf` em `/etc/zabbix/zabbix_server.conf`. Se seu arquivo está em outro local:

```php
// Edite em includes/ConfigManager.php
$config = new ConfigManager('/seu/caminho/zabbix_server.conf');
```

### PDF não gera

Certifique-se que a pasta `/tmp` tem permissão de escrita:

```bash
ls -la /tmp | grep zabbix
```

Se necessário, crie diretório:

```bash
mkdir -p /var/lib/zabbix/reports
chmod 755 /var/lib/zabbix/reports
```

## 📝 Exemplos de Uso

### Gerar relatório programaticamente

```php
<?php
require_once('/usr/share/zabbix/ui/modules/advanced_reports/includes/DatabaseManager.php');
require_once('/usr/share/zabbix/ui/modules/advanced_reports/includes/ConfigManager.php');
require_once('/usr/share/zabbix/ui/modules/advanced_reports/includes/ReportProcessor.php');

use AdvancedReports\Includes\{DatabaseManager, ConfigManager, ReportProcessor};

$config = new ConfigManager();
$dbConfig = $config->getDatabaseConfig();
$dbType = $config->getDatabaseType();

$db = new DatabaseManager(
	$dbConfig['DBHost'],
	$dbConfig['DBName'],
	$dbConfig['DBUser'],
	$dbConfig['DBPassword'],
	$dbType
);

$processor = new ReportProcessor($db);

// Obter dados do host
$host = $db->getHost('10001'); // hostid
$items = $db->getHostItems('10001', 50);

// Processar período
$timeFrom = time() - 86400 * 7; // 7 dias atrás
$timeTill = time();

foreach ($items as $item) {
	$data = $processor->processItemData($item['itemid'], $timeFrom, $timeTill);
	echo "Item: {$item['name']}\n";
	echo "Pontos: {$data['history_points']}\n";
	echo "Média: {$data['statistics']['avg_value']}\n";
}
?>
```

## 🤝 Contribuindo

1. Faça fork do repositório
2. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
3. Commit suas mudanças (`git commit -m 'Add AmazingFeature'`)
4. Push para a branch (`git push origin feature/AmazingFeature`)
5. Abra um Pull Request

## 📄 Licença

Este projeto está licenciado sob a GPL-2.0 - veja o arquivo LICENSE para detalhes.

## 🆘 Suporte

- 📖 [Documentação Zabbix Modules](https://www.zabbix.com/documentation/current/en/devel/modules)
- 🐛 [Issues](https://github.com/seu-usuario/advanced_reports/issues)
- 💬 [Forum](https://www.zabbix.com/forum/)

## ℹ️ Informações Adicionais

- **Versão do Módulo**: 1.0.0
- **Compatibilidade**: Zabbix 7.0+
- **Autor**: Automações Rumo
- **Data de Criação**: 2024

---

**Desenvolvimento**: Este módulo segue a arquitetura oficial de módulos Zabbix e não requer API HTTP externa, usando acesso direto ao banco de dados do Zabbix.
