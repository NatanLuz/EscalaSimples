# Design System V2

O EscalaSimples usa superfícies neutras e laranja para ações principais e navegação ativa. Os tokens ficam em `resources/css/app.css`: fundo `#141414`, superfície `#1c1c1c`, componente `#292929`, borda `#353535`, destaque `#f97316`, texto `#fafafa` e texto secundário `#a3a3a3`. O tema claro define os mesmos tokens para superfícies claras. A preferência é armazenada em `localStorage` no navegador.

A tipografia usa Inter quando disponível no sistema, seguida pela fonte sans-serif nativa. A estrutura autenticada é `AppLayout`: navegação lateral, identificação da empresa, caminho da página, ação de tema e conteúdo responsivo. No celular a navegação abre por botão. Setores, jornadas e atribuições têm navegação contextual em Minha empresa.

Use `.ds-primary` para a ação principal, os tokens para cores e bordas e foco visível para controles. Preserve legendas, identificações textuais, erros associados a campos e estados vazios. Tabelas largas devem rolar dentro de seu próprio contêiner. No editor, `T` indica trabalho e `F` indica folga; a cor complementa essas letras.

Componentes e formulários de domínio existentes devem ser reaproveitados. Novas telas não devem apresentar dados fictícios, métricas inventadas ou ações sem implementação.

Os componentes compartilhados `PageHeading`, `Panel`, `EmptyState`, `Feedback` e `Drawer` ficam em `resources/js/Components/Interface.jsx`. O painel contextual é utilizado para cadastro e edição de colaboradores, setores e jornadas; as rotas diretas de formulário continuam disponíveis. Ações em lote aparecem após a seleção de registros.

Mensagens de sucesso, atenção e erro mantêm significado textual e contraste próprio em ambos os temas. Os painéis contextuais recebem foco ao abrir, restringem a navegação por Tab, aceitam Escape e devolvem o foco ao controle anterior. Antes de acrescentar um novo padrão, consulte os componentes existentes e confira sua apresentação em telas pequenas e nos dois temas.
