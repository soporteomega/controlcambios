<div style="background: #f2f2f2; padding: 32px 16px; font-family: Arial, Helvetica, sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"
    style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e4e4e4;">
    <tr>
      <td style="padding: 20px 32px; border-bottom: 3px solid #1f1f1f;">
        <img src="https://omegasolucionesweb.com/skins/page/images/logo-new.png" alt="" height="36" style="display: block; border: 0;">
      </td>
    </tr>
    <tr>
      <td style="padding: 28px 32px 4px;">
        <p style="margin: 0 0 6px; font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase; color: #999999;">
          Formulario de contacto
        </p>
        <h1 style="margin: 0; font-size: 19px; color: #1f1f1f; font-weight: bold;">Nueva consulta recibida</h1>
      </td>
    </tr>
    <tr>
      <td style="padding: 20px 32px 4px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
          <tr>
            <td width="140" valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #8a8a8a; font-size: 13px;">
              Nombre
            </td>
            <td valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #1f1f1f; font-size: 14px;">
              <?= $this->e($this->data['name']) ?>
            </td>
          </tr>
          <tr>
            <td width="140" valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #8a8a8a; font-size: 13px;">
              Correo electrónico
            </td>
            <td valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #1f1f1f; font-size: 14px;">
              <?= $this->e($this->data['email']) ?>
            </td>
          </tr>
          <?php // Telefono y motivo son opcionales y no todos los formularios que usan
                // esta plantilla los mandan: una fila con la etiqueta y nada al lado
                // parece un dato que se perdio. ?>
          <?php if (!empty($this->data['phone'])) { ?>
            <tr>
              <td width="140" valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #8a8a8a; font-size: 13px;">
                Celular
              </td>
              <td valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #1f1f1f; font-size: 14px;">
                <?= $this->e($this->data['phone']) ?>
              </td>
            </tr>
          <?php } ?>
          <?php if (!empty($this->data['reason'])) { ?>
            <tr>
              <td width="140" valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #8a8a8a; font-size: 13px;">
                Motivo
              </td>
              <td valign="top" style="padding: 11px 0; border-bottom: 1px solid #eeeeee; color: #1f1f1f; font-size: 14px;">
                <?= $this->e($this->data['reason']) ?>
              </td>
            </tr>
          <?php } ?>
          <tr>
            <td width="140" valign="top" style="padding: 11px 0; color: #8a8a8a; font-size: 13px;">
              Mensaje
            </td>
            <td valign="top" style="padding: 11px 0; color: #1f1f1f; font-size: 14px; line-height: 1.5;">
              <?= nl2br($this->e($this->data['message'])) ?>
            </td>
          </tr>
        </table>
      </td>
    </tr>
    <tr>
      <td style="padding: 20px 32px 28px;">
        <p style="margin: 0; font-size: 12px; color: #aaaaaa;">
          Este mensaje se generó automáticamente desde el formulario de contacto del sitio web.
        </p>
      </td>
    </tr>
  </table>
</div>
