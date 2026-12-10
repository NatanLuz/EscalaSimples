# EscalaSimples o seu organizador para escalas de trabalho 

Aplicação Web em desenvolvimento para organizar escalas de trabalho e folgas, com cadastro de empresas, colaboradores, jornadas, calendário mensal e datas especiais.

## Tecnologias e Requisitos

- PHP 8.2 ou superior, com extensões exigidas pelo Laravel e PDO MySQL.
- Composer 2, Node.js 24 e npm; Laravel 12, React 19, Inertia 2, esbuild e Tailwind CSS 4.
- MySQL local. O MariaDB do XAMPP pode ser usado para desenvolvimento, mas a compatibilidade com MySQL deve ser testada separadamente.

O Laravel 12 recebe correções de segurança até 24/02/2027. Planeje atualizar o PHP para 8.3 ou superior e migrar para uma versão mais recente do Laravel. Consulte os requisitos da versão escolhida.

## Instalação no Windows

No PowerShell, dentro na pasta do projeto:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm install
npm run build
```

Configure `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no arquivo `.env` conforme sua instalação. Use um banco exclusivo para desenvolvimento, criado previamente por um administrador, e um usuário com permissões adequadas. Confirme o servidor, o banco e as migrations pendentes antes de executar `php artisan migrate`; não suponha que o banco esteja vazio. Nunca versione o `.env` ou compartilhe credenciais. Sessões e cache usam arquivos durante o desenvolvimento.

Se `node` ou `npm` não funcionar por conflito no PATH, verifique com `Get-Command node,npm -All` e coloque a pasta da instalação do Node antes dos atalhos conflitantes. Na sessão atual pode-se usar `$env:PATH = 'C:\Program Files\nodejs;' + $env:PATH`.

## Desenvolvimento e Produção

Em terminais separados, execute `php artisan serve` e `npm run dev`, e abra `http://127.0.0.1:8000`. O segundo comando observa alterações no JavaScript e no CSS; atualize a página no navegador após a recompilação. `npm run build` gera os arquivos minificados em `public/build`. Gere o build antes de iniciar a aplicação ou executar os testes de integração.

O esbuild agrupa JSX e JavaScript; o Tailwind CLI gera o CSS. O Blade carrega os arquivos produzidos e um hash de ambos é usado para versionar os assets do Inertia e invalidar o cache. A resolução de páginas é explícita, adequada à base atual. Não há hot module replacement nem integração automática com o manifesto Vite; expansão para divisão de bundles e atualização em tempo real exigirá configuração adicional.

## MySQL + Docker

A configuração `compose.yaml` prepara uma instância exclusiva MySQL 8.4, publicada somente em `127.0.0.1:3309`, com o volume persistente `escalasimples-local-mysql-data`. O script de inicialização cria os bancos `escalasimples` e `escalasimples_test` e os usuários `escala_dev` e `escala_test`, com permissões apenas em seus respectivos bancos. A inicialização automática ocorre somente quando o volume está vazio; alterar credenciais depois não modifica usuários já criados.

Instale Docker Desktop com Docker Compose e crie `.env.docker` com três senhas hexadecimais aleatórias diferentes, com pelo menos 32 caracteres. O arquivo `.env.docker.example` mostra as variáveis esperadas. Para gerar um arquivo novo no PowerShell, sem sobrescrever um existente:

```powershell
if (Test-Path .env.docker) { throw 'Arquivo .env.docker já existe.' }
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$values = foreach ($i in 1..3) {
    $bytes = New-Object byte[] 32
    $rng.GetBytes($bytes)
    ([BitConverter]::ToString($bytes) -replace '-', '').ToLowerInvariant()
}
$rng.Dispose()
$lines = ('MYSQL_ROOT_PASSWORD={0}' -f $values[0]), ('ESCALA_DEV_PASSWORD={0}' -f $values[1]), ('ESCALA_TEST_PASSWORD={0}' -f $values[2])
[System.IO.File]::WriteAllLines((Join-Path (Get-Location).Path '.env.docker'), [string[]]$lines)
```

Esse arquivo contém segredos e é ignorado pelo Git. No PowerShell, inicie e consulte a instância com:

```powershell
docker compose --env-file .env.docker up -d
docker compose --env-file .env.docker ps
```

Para usar o banco de desenvolvimento, preserve seu `.env` anterior e configure nele `DB_HOST=127.0.0.1`, `DB_PORT=3309`, `DB_DATABASE=escalasimples`, `DB_USERNAME=escala_dev` e `DB_PASSWORD` com a senha de desenvolvimento do arquivo local. Confirme o servidor, o usuário e o banco antes de executar `php artisan migrate`. Não use o usuário root na aplicação. A suíte PHPUnit continua usando SQLite em memória.

Para executar a suíte MySQL exclusiva, use `powershell -ExecutionPolicy Bypass -File scripts/mysql-integration.ps1 -Migrate`. O script valida o container saudável, o servidor, a porta, o banco e a conta de teste antes de aplicar migrations pendentes e iniciar os testes. A suíte verifica permissões, constraints, fluxos HTTP e concorrência do salvamento mensal usando conexões independentes. O teste de concorrência mantém empresas e colaboradores fictícios identificados no banco de testes. O teste anterior de concorrência foi escrito para MariaDB e usa tabelas de diagnóstico indisponíveis da mesma forma no MySQL 8.4; ele não é chamado pelo roteiro. A suíte MySQL é complementar e não substitui todos os testes SQLite.

Para parar ou iniciar novamente sem apagar dados, use `docker compose --env-file .env.docker stop` e `docker compose --env-file .env.docker start`. O volume contém os dados persistentes: não use `down -v`, `docker volume rm` ou limpeza de volumes sem backup e autorização. O container e as migrations desta configuração precisam ser validados no ambiente antes de serem considerados prontos para uso.

## Impressão de escala mensal em PDF

No calendário de um mês **salvo**, clique em **Imprimir / salvar PDF**. A página apresenta a escala completa em folhas A4 horizontais, com 24 colaboradores por folha, e permite usar **Salvar como PDF** no diálogo de impressão do navegador. Isso permite criar **um único arquivo** com todos os colaboradores da revisão mensal (até o limite de 1.000 colaboradores do editor), sem instalar uma biblioteca pesada de geração de PDF no servidor.

A exportação utiliza exclusivamente o snapshot mensal da empresa autenticada, não disponibiliza meses sem escala salva, inclui mês, revisão, identificação da empresa, legenda e data de emissão. Os nomes são escapados pelo Blade e a resposta marca o conteúdo como privado e não armazenável em cache. Para diagnóstico ou impressão parcial, o parâmetro opcional `page=1` abre lotes de 100 colaboradores.

A aplicação ainda lê o snapshot JSON integralmente, mas o navegador é responsável pela geração do PDF. A suíte de testes mede tempo e pico incremental de memória do HTML para **700 colaboradores** e, quando a ferramenta está disponível no runner, o pipeline gera um PDF real com Chrome headless, examina seu formato e verifica a presença do primeiro e do último colaborador. O resultado concreto desses testes é o critério de aceitação; não presuma equivalência com todos os navegadores ou configurações de impressora. A impressão pela interface também deve ser revisada manualmente antes do lançamento público.

O botão de impressão não fornece diretamente uma resposta `application/pdf`: ele abre um documento HTML paginado, que pode ser salvo como PDF pelo navegador. Nenhuma dependência nova foi exigida e não há cobranças de geração no servidor.

## Verificações automáticas no GitHub

O pipeline principal executa build do frontend com esbuild, Laravel Pint, suíte PHPUnit SQLite e uma prova de geração de PDF A4 com Chrome headless e 700 colaboradores fictícios. A rotina separada **MySQL integration** inicia um container exclusivo MySQL 8.4, usa senhas aleatórias geradas somente no runner, verifica o destino autorizado antes das migrations, executa as verificações de constraints/concorrência e a suíte MySQL dedicada. Ao terminar, o runner encerra o container **sem excluir volumes locais**.

Para reproduzir a integração no Windows, continue usando `scripts/mysql-integration.ps1 -Migrate` conforme as instruções anteriores. No CI Linux, a rotina equivalente é `scripts/mysql-ci.sh`, projetada para trabalhar somente com o container de teste identificado. Não execute esse roteiro com banco de clientes ou de produção.

O `DatabaseSeeder` padrão não cria usuários ou senhas conhecidas. Para preparar uma demonstração, registre uma empresa fictícia pelo formulário; nunca utilize credenciais publicadas no repositório.

## Testes

Execute `php artisan test` e `vendor/bin/pint --test` (no Windows, `vendor\bin\pint.bat --test`). A suíte usa SQLite em memória, com `pdo_sqlite`, e define as variáveis de teste em `phpunit.xml`. A classe base valida o ambiente e a conexão antes dos recursos como `RefreshDatabase` e disponibiliza apenas a conexão SQLite aos testes Laravel. Variáveis externas conflitantes ou cache de configuração de outro ambiente podem causar uma interrupção de segurança: remova as variáveis conflitantes e, se necessário, o cache com `php artisan config:clear`.

Essa proteção cobre os testes Laravel que estendem `Tests\TestCase`; não protege comandos Artisan manuais, conexões criadas diretamente ou testes que modifiquem a configuração após a validação. Nunca execute `migrate:fresh`, `db:wipe` ou equivalentes em bancos existentes sem verificar o destino e obter autorização. SQLite não reproduz integralmente tipos, índices, constraints e comportamento do MySQL. A suíte MySQL separada usa um banco exclusivo e valida explicitamente o destino, mas é complementar à suíte SQLite. A renderização visual deve ser verificada também no navegador.

## Decisões e próximos passos

Cada empresa tem no máximo um usuário administrador no MVP; a restrição única em `users.company_id` deverá ser revista quando houver suporte a mais contas. A criação de empresa e administrador ocorre em transação no serviço `CreateCompanyWithAdministrator`, que recebe dados já validados. O painel obtém a empresa pelo usuário autenticado. O acesso usa sessão Laravel e a limitação de tentativas de login utiliza o cache configurado. Recuperação de acesso por e-mail ainda não está disponível.

As migrations de empresas recusam a execução se houver usuários existentes; nesses casos é necessário planejar a associação dos registros antes de aplicar as mudanças. Execute migrations apenas após confirmar o banco de destino e seu conteúdo.

O projeto é um monólito Laravel com React integrado por Inertia, sem API separada e sem Vite. O painel tem testes de isolamento entre duas empresas; os futuros recursos devem ter suas próprias consultas autorizadas e testes de acesso cruzado. A aplicação permanece em desenvolvimento com dados fictícios.

A interface autenticada compartilha navegação, temas e componentes descritos em [docs/design-system.md](docs/design-system.md). O tema é salvo no navegador. Cadastro e edição de colaboradores, setores e padrões de jornada utilizam painéis contextuais; as rotas diretas continuam disponíveis.

O comando diagnóstico `php artisan db:show --counts` requer a extensão PHP `intl`. Para conferir o PHP e a configuração em uso, execute `php -v`, `php --ini` e `php -m`. Se a extensão estiver instalada e desabilitada, sua ativação depende da instalação local do PHP e da autorização do responsável pela configuração compartilhada; no XAMPP, consulte a diretiva `extension=intl` do `php.ini` carregado e reinicie os processos PHP após a alteração. A extensão não é necessária para os fluxos atuais verificados da aplicação.

Setores e colaboradores são associados à empresa autenticada. Nomes de setores são normalizados removendo espaços excedentes e comparando letras sem diferenciar maiúsculas de minúsculas; acentos permanecem significativos. Um setor inativo permanece nos colaboradores já vinculados, mas não pode receber novos vínculos. Colaboradores podem ficar sem setor e nomes repetidos são permitidos. A chave estrangeira composta impede vínculos entre empresas; não há exclusão de setores ou colaboradores na interface.

## Importação e alterações em lote

Na página de colaboradores, baixe o modelo CSV e use as colunas `nome,setor`, nessa ordem. O arquivo deve ser UTF-8, com ou sem BOM, separado por vírgula ou ponto e vírgula; não use quebras de linha dentro dos campos. Cada setor deve existir e estar ativo na empresa. A prévia mostra até 50 linhas e 50 erros e não cria colaboradores. Nomes repetidos no arquivo ou semelhantes aos encontrados nos registros existentes são apenas avisos de possíveis homônimos; a verificação de existentes depende da comparação de nomes do banco e não identifica todas as duplicidades.

Após revisar, confirme na mesma página: o navegador reenvia o arquivo, e o servidor confere o hash e revalida os dados e setores em transação. Cada prévia válida pode ser confirmada uma vez e expira em 60 minutos. Uma nova prévia do mesmo arquivo é uma nova operação e pode gerar colaboradores homônimos. O arquivo enviado não é armazenado permanentemente; a tabela `employee_imports` guarda o identificador, hash, empresa e situação da operação, sem nomes dos colaboradores. O modelo baixado contém apenas cabeçalhos fixos, sem dados fornecidos por usuários.

O limite inicial é 1.000 registros e 2.048 KiB por arquivo, ajustável pelas variáveis `EMPLOYEE_IMPORT_MAX_ROWS` e `EMPLOYEE_IMPORT_MAX_KB`. O PHP e o servidor web também precisam aceitar o tamanho configurado. A importação de 5.000 registros requer validação de desempenho antes de aumentar o limite. No Windows, se o PHP não conseguir escrever em `upload_tmp_dir`, configure um diretório temporário gravável na instalação local do PHP. Na listagem, é possível selecionar colaboradores da página e ativá-los, desativá-los ou alterar seu setor em lote, com confirmação e sem exclusão física.

## Jornadas e padrões de folga

Padrões semanais definem trabalho e folga de segunda a domingo. Ciclos contínuos usam a data de referência como primeiro dia da sequência e não reiniciam no início de semanas, meses ou anos. Uma escala 12x36 pode ser representada por um ciclo de trabalho e folga com turno de 12 horas; o dia do trabalho é a data de início do turno. Quando o horário de término é anterior ao de início, o término ocorre no dia seguinte. O sistema não certifica conformidade trabalhista.

Alterar um padrão cria uma nova versão; atribuições já feitas continuam ligadas à versão original. As datas de início e fim de vigência são inclusivas. Para substituir um padrão, encerre a atribuição anterior antes de registrar a nova, sem sobreposição. Atribuições em lote são transacionais. Colaboradores inativos não recebem novas atribuições, mas as existentes são preservadas. Padrões inativos não aceitam novas atribuições; as existentes continuam válidas. Exceções registram histórico e prevalecem sobre o padrão na data indicada, sem modificar o ciclo.

O encerramento exige motivo e registra usuário, empresa, datas anteriores e novas e horário da alteração. O cálculo identifica um turno que termina no dia seguinte com `ends_next_day`; a situação de cada data se refere ao início do turno, não às horas trabalhadas em cada data. Horários devem ser informados em pares diferentes e exigem ao menos um dia de trabalho. O nome do padrão não determina a duração: para representar 12x36, o gestor deve conferir a sequência e informar um turno de 12 horas.

Os testes manuais de MariaDB exigem a conexão local `mysql` e o banco exclusivo `escalasimples_test`, com as migrations aplicadas. No PowerShell, use `$env:DB_DATABASE='escalasimples_test'` e execute `php tests/Integration/MariaDbConstraints.php` e `php tests/Integration/MariaDbConcurrency.php`. O primeiro reverte seus dados; o segundo mantém empresas e registros fictícios identificados no banco de testes para permitir conexões concorrentes e inspeção posterior. Nunca execute esses testes no banco de desenvolvimento.

## Calendário e Feriados

A tela inicial de escalas permite montar uma escala mensal e salvar todas as alterações em uma transação. Colaboradores digitados são cadastrados somente ao salvar; remover alguém da escala não exclui o cadastro. A escala salva mantém revisões e rejeita uma gravação com versão desatualizada. O modelo inicial 6x1 exige exatamente um dia de folga semanal; o modelo personalizado admite outras configurações, que devem ser conferidas pelo gestor. O servidor limita cada array de dias do mês a no máximo 31 elementos e valida o comprimento exato do mês. Uma escala mensal salva prevalece sobre as jornadas recorrentes somente naquele mês; novos colaboradores não entram automaticamente em uma revisão já salva. Ao adicionar colaboradores existentes, a tela usa as jornadas e exceções anteriores como ponto de partida; os dias sem escala usam as folgas padrão selecionadas.

As escalas mensais salvas são registros próprios e não alteram as jornadas recorrentes nem as exceções históricas. Para um mês salvo, o calendário administrativo e seus indicadores usam os dias registrados na escala mensal. A edição desse mês ocorre no editor mensal. O histórico mensal registra trabalho e folga, mas ainda não congela os horários dos turnos: a consulta administrativa usa os horários das jornadas disponíveis no momento da consulta.

Se o mês selecionado ainda não possui escala e o mês imediatamente anterior foi salvo, o editor apresenta um rascunho reaproveitado com colaboradores ativos, modelo e folgas padrão. Dias são recalculados para o novo período; ajustes pontuais do mês anterior não são copiados. O gestor pode começar do zero e deve salvar o rascunho para persistir o mês. Escalas já salvas não são substituídas automaticamente.

Na grade, clique no nome de um colaborador para configurar folgas semanais individuais recorrentes e clique nas células para fazer ajustes pontuais. As folgas individuais são registradas na escala mensal e consideradas no reaproveitamento seguinte; não são convertidas automaticamente em atribuições administrativas de jornada. Ajustes pontuais de escalas antigas não são presumidos recorrentes. O salvamento preserva as revisões e recusa alterações concorrentes baseadas em revisão desatualizada.

A página de escalas calcula o mês para até 20 colaboradores por página a partir das versões de jornadas, vigências e exceções existentes. O filtro por padrão inclui qualquer atribuição que tenha vigorado no mês. Os indicadores podem abranger a página, o conjunto filtrado ou toda a empresa e representam programação, não presença. Na cobertura diária por setor, uma pessoa cujo turno da data anterior continua após a meia-noite também é considerada, sem contagem duplicada no mesmo setor. Turnos sem horário não permitem inferir continuidade.

As migrations e os cenários cobertos pela suíte MySQL foram validados no MySQL 8.4.13 do container exclusivo. Essa suíte não cobre integralmente todos os testes SQLite. A validação da implementação atual no MariaDB continua pendente; SQLite em memória não substitui a validação desses mecanismos.

Os feriados nacionais fixos são gerados por ano conforme a [Lei nº 10.607/2002](https://www.planalto.gov.br/ccivil_03/leis/2002/l10607.htm), a [Lei nº 6.802/1980](https://www.planalto.gov.br/ccivil_03/leis/l6802.htm) e a [Lei nº 14.759/2023](https://www.planalto.gov.br/ccivil_03/_ato2023-2026/2023/lei/l14759.htm), com limites conservadores de vigência; para períodos anteriores pode haver datas não listadas. Páscoa permite calcular Carnaval, Paixão de Cristo e Corpus Christi. A [Portaria MGI nº 11.460/2025](https://legis.sigepe.gov.br/sigepe-bgp-ws-legis/legis-service/download/?id=0026440285-ALPDF%2F2025) classifica datas de 2026 para a administração federal; para os demais anos as datas móveis são informativas e exigem verificar a legislação local e a portaria aplicável, sem presumir ponto facultativo ou feriado. A [Lei nº 9.093/1995](https://www.planalto.gov.br/ccivil_03/leis/l9093.htm) trata dos feriados religiosos municipais. Nenhuma data altera a escala automaticamente. Datas estaduais e municipais continuam cadastradas manualmente e dependem da localidade configurada; não há consulta externa em tempo real.

Após confirmar o destino do MariaDB de testes e aplicar nele a migration pendente, execute `php tests/Integration/HolidayConstraints.php` com `DB_DATABASE=escalasimples_test`. Esse teste verifica unicidade e chave estrangeira dentro de uma transação revertida. Não execute o teste em bancos de desenvolvimento ou produção.
