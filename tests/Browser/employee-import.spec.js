import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('CSV preview and cancellation do not create employees before confirmation', async ({ page }) => {
  const password = randomUUID();
  const names = ['Lúcia Teste', 'João Teste'];
  const department = 'Caixa';

  await page.goto('/cadastro');
  await page.getByLabel('Nome da empresa').fill('Empresa Fictícia');
  await page.getByLabel('Nome do administrador').fill('Admin Teste');
  await page.getByLabel('E-mail').fill(`csv-${randomUUID()}@example.test`);
  await page.getByLabel('Senha', { exact: true }).fill(password);
  await page.getByLabel('Confirme a senha').fill(password);
  await page.getByRole('button', { name: 'Criar acesso' }).click();
  await expect(page).toHaveURL('/minhas-escalas');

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
});
