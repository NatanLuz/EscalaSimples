import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

async function registerCompany(page, companyName) {
  const password = randomUUID();
  await page.goto('/cadastro');
  await page.getByLabel('Nome da empresa').fill(companyName);
  await page.getByLabel('Nome do administrador').fill('Admin Teste');
  await page.getByLabel('E-mail').fill(`csv-${randomUUID()}@example.test`);
  await page.getByLabel('Senha', { exact: true }).fill(password);
  await page.getByLabel('Confirme a senha').fill(password);
  await page.getByRole('button', { name: 'Criar acesso' }).click();
  await expect(page).toHaveURL('/minhas-escalas');
}

test('confirmed CSV records stay inside their company schedule', async ({ page, browser, baseURL }) => {
  const names = ['Lúcia Teste', 'João Teste'];
  const department = 'Caixa';

  await registerCompany(page, 'Empresa Fictícia A');

  await page.goto('/setores/create');
  await page.getByLabel('Nome', { exact: true }).fill(department);
  await page.getByRole('button', { name: 'Salvar' }).click();
  await expect(page).toHaveURL('/setores');
  await expect(page.getByRole('cell', { name: department, exact: true })).toBeVisible();

  await page.goto('/colaboradores');
  const empty = page.getByText('Nenhum registro encontrado.', { exact: true });
  await expect(empty).toBeVisible();

  const importLink = page.getByRole('link', { name: 'Importar CSV' });
  const back = page.getByRole('link', { name: 'Voltar aos colaboradores' });
  const preview = page.getByRole('region', { name: 'Prévia' });
  const confirm = page.getByRole('button', { name: 'Confirmar importação' });

  async function upload(secondDepartment) {
    const csv = `nome,setor\r\n${names[0]},${department}\r\n${names[1]},${secondDepartment}\r\n`;
    await page.getByLabel('Arquivo CSV').setInputFiles({
      name: 'colaboradores.csv',
      mimeType: 'text/csv',
      buffer: Buffer.from(csv, 'utf8'),
    });
    await page.getByRole('button', { name: 'Validar arquivo' }).click();
  }

  await importLink.click();
  await upload('Sem cadastro');
  await expect(preview.getByText(/^Linha 3:/)).toBeVisible();
  await expect(confirm).toHaveCount(0);
  await back.click();
  await expect(empty).toBeVisible();

  await importLink.click();
  await upload(department);
  await expect(preview.getByText('2 linhas válidas; 0 com erro.', { exact: false })).toBeVisible();
  page.once('dialog', dialog => dialog.dismiss());
  await confirm.click();
  await back.click();
  await expect(empty).toBeVisible();

  await importLink.click();
  await upload(department);
  page.once('dialog', dialog => dialog.accept());
  await confirm.click();
  await expect(page).toHaveURL('/colaboradores');
  await expect(page.getByText('2 colaboradores importados com sucesso.', { exact: true })).toBeVisible();

  await page.reload();
  await expect(page.locator('tbody tr')).toHaveCount(names.length);
  for (const name of names) {
    const row = page.getByRole('row').filter({ has: page.getByRole('cell', { name, exact: true }) });
    await expect(row.getByRole('cell', { name: department, exact: true })).toBeVisible();
  }

  const month = '2028-02';
  const day = `${month}-02`;
  const employee = names[0];
  await page.goto(`/minhas-escalas?month=${month}`);
  await page.getByText('+ Adicionar colaborador', { exact: true }).click();
  const existing = page.getByLabel('Ou selecione alguém já cadastrado');
  const options = await existing.getByRole('option').allTextContents();
  for (const name of names) {
    expect(options.filter(label => label.startsWith(`${name} · `))).toHaveLength(1);
  }

  const importedLabel = options.find(label => label.startsWith(`${employee} · `));
  await existing.selectOption({ label: importedLabel });
  await page.getByRole('button', { name: '＋ Adicionar', exact: true }).click();
  const workDay = page.getByRole('button', { name: `${employee}, ${day}: trabalho. Alterar`, exact: true });
  await expect(workDay).toBeVisible();
  await workDay.click();
  await expect(page.getByRole('button', { name: `${employee}, ${day}: folga. Alterar`, exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Salvar escala' }).click();
  await expect(page.getByText('Escala salva com sucesso.', { exact: true })).toBeVisible();

  await page.getByRole('link', { name: 'Consultar escalas' }).click();
  await page.getByLabel('Selecionar mês').fill(month);
  await page.getByRole('button', { name: 'Ir', exact: true }).click();
  await expect(page).toHaveURL(new RegExp(`[?&]month=${month}(&|$)`));
  const dayOff = page.getByRole('button', { name: `${employee}, ${day}: Folga`, exact: true });
  await expect(dayOff).toBeVisible();
  await page.reload();
  await expect(dayOff).toBeVisible();

  await page.goto('/colaboradores');
  await expect(page.locator('tbody tr')).toHaveCount(names.length);
  for (const name of names) {
    await expect(page.getByRole('cell', { name, exact: true })).toHaveCount(1);
  }

  const otherContext = await browser.newContext({ baseURL });
  try {
    const other = await otherContext.newPage();
    const otherEmployee = 'Inês Teste';
    await registerCompany(other, 'Empresa Fictícia B');

    await other.goto('/colaboradores/create');
    await other.getByLabel('Nome', { exact: true }).fill(otherEmployee);
    await other.getByRole('button', { name: 'Salvar', exact: true }).click();
    await expect(other).toHaveURL('/colaboradores');
    await expect(other.getByRole('cell', { name: otherEmployee, exact: true })).toBeVisible();

    await other.goto(`/minhas-escalas?month=${month}`);
    await other.getByText('+ Adicionar colaborador', { exact: true }).click();
    const otherPicker = other.getByLabel('Ou selecione alguém já cadastrado');
    await expect(otherPicker.getByRole('option', { name: new RegExp(`^${otherEmployee} · `) })).toHaveCount(1);
    for (const name of names) {
      await expect(otherPicker.getByRole('option', { name: new RegExp(`^${name} · `) })).toHaveCount(0);
    }

    await other.goto(`/escalas?month=${month}`);
    await expect(other.getByRole('rowheader').filter({ hasText: otherEmployee })).toBeVisible();
    for (const name of names) {
      await expect(other.getByRole('rowheader').filter({ hasText: name })).toHaveCount(0);
    }
  } finally {
    await otherContext.close();
  }
});

test('changing a reviewed CSV requires a fresh preview before importing', async ({ page }) => {
  const department = 'Caixa';
  const firstName = 'Lúcia Teste';
  const secondName = 'Marília Teste';
  await registerCompany(page, 'Empresa Fictícia CSV');

  await page.goto('/setores/create');
  await page.getByLabel('Nome', { exact: true }).fill(department);
  await page.getByRole('button', { name: 'Salvar' }).click();
  await expect(page).toHaveURL('/setores');

  await page.goto('/colaboradores');
  await page.getByRole('link', { name: 'Importar CSV' }).click();
  const preview = page.getByRole('region', { name: 'Prévia' });
  const confirm = page.getByRole('button', { name: 'Confirmar importação' });
  const validate = page.getByRole('button', { name: 'Validar arquivo' });
  const stale = page.getByRole('status').filter({ hasText: 'Valide o arquivo selecionado para revisar uma nova prévia.' });
  async function selectFile(employeeName) {
    await page.getByLabel('Arquivo CSV').setInputFiles({
      name: 'colaboradores.csv',
      mimeType: 'text/csv',
      buffer: Buffer.from(`nome,setor\r\n${employeeName},${department}\r\n`, 'utf8'),
    });
  }
  await selectFile(firstName);
  await validate.click();
  await expect(preview.getByRole('cell', { name: firstName, exact: true })).toBeVisible();
  await expect(confirm).toBeEnabled();

  // The filename remains the same, but the contents differ.
  await selectFile(secondName);
  await expect(stale).toBeVisible();
  await expect(preview).toHaveCount(0);
  await expect(confirm).toHaveCount(0);

  await validate.click();
  await expect(stale).toHaveCount(0);
  await expect(preview.getByRole('cell', { name: secondName, exact: true })).toBeVisible();
  await expect(preview.getByRole('cell', { name: firstName, exact: true })).toHaveCount(0);
  await expect(confirm).toBeEnabled();

  page.once('dialog', dialog => dialog.accept());
  await confirm.click();
  await expect(page).toHaveURL('/colaboradores');
  await expect(page.getByText('1 colaboradores importados com sucesso.', { exact: true })).toBeVisible();
  await page.reload();
  await expect(page.locator('tbody tr')).toHaveCount(1);
  await expect(page.getByRole('cell', { name: secondName, exact: true })).toBeVisible();
  await expect(page.getByRole('cell', { name: firstName, exact: true })).toHaveCount(0);
});
