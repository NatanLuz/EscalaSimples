import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('a saved monthly edit persists in the calendar after reload', async ({ page }) => {
  const email = `schedule-${randomUUID()}@example.test`;
  const password = randomUUID();
  const employee = 'Lúcia Teste';
  const month = '2028-02';
  const day = `${month}-02`;

  await page.goto('/cadastro');
  await page.getByLabel('Nome da empresa').fill('Empresa Fictícia');
  await page.getByLabel('Nome do administrador').fill('Admin Teste');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha', { exact: true }).fill(password);
  await page.getByLabel('Confirme a senha').fill(password);
  await page.getByRole('button', { name: 'Criar acesso' }).click();
  await expect(page).toHaveURL('/minhas-escalas');

  await page.context().clearCookies();
  await page.goto('/login');
  await page.getByLabel('E-mail').fill(email);
  await page.getByLabel('Senha', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page).toHaveURL('/minhas-escalas');

  await page.goto(`/minhas-escalas?month=${month}`);
  await page.getByText('+ Adicionar colaborador', { exact: true }).click();
  await page.getByLabel('Nome do colaborador').fill(employee);
  await page.getByRole('button', { name: '＋ Adicionar', exact: true }).click();

  const workDay = page.getByRole('button', { name: `${employee}, ${day}: trabalho. Alterar`, exact: true });
  const save = page.getByRole('button', { name: 'Salvar escala' });
  await expect(workDay).toBeVisible();
  await save.click();
  await expect(page.getByText('Escala salva com sucesso.', { exact: true })).toBeVisible();

  await workDay.click();
  await expect(page.getByRole('button', { name: `${employee}, ${day}: folga. Alterar`, exact: true })).toBeVisible();
  await save.click();
  await expect(page.getByText('Escala salva com sucesso.', { exact: true })).toBeVisible();

  await page.getByRole('link', { name: 'Consultar escalas' }).click();
  await page.getByLabel('Selecionar mês').fill(month);
  await page.getByRole('button', { name: 'Ir', exact: true }).click();
  await expect(page).toHaveURL(new RegExp(`[?&]month=${month}(&|$)`));
  const dayOff = page.getByRole('button', { name: `${employee}, ${day}: Folga`, exact: true });
  await expect(dayOff).toBeVisible();
  await page.reload();
  await expect(dayOff).toBeVisible();
});
