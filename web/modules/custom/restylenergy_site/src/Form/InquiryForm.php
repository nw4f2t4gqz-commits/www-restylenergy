<?php

namespace Drupal\restylenergy_site\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

final class InquiryForm extends FormBase {

  public function getFormId(): string {
    return 'restylenergy_inquiry_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['#attributes']['id'] = 'form';
    $form['#attributes']['class'][] = 'energy-inquiry-form';
    $form['#attached']['library'][] = 'restylenergy_site/contact';
    $form['#cache']['max-age'] = 0;

    $form['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Křestní jméno'),
      '#required' => TRUE,
      '#maxlength' => 80,
      '#autocomplete' => 'given-name',
    ];
    $form['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Příjmení'),
      '#required' => TRUE,
      '#maxlength' => 80,
      '#autocomplete' => 'family-name',
    ];
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('E-mail'),
      '#required' => TRUE,
      '#maxlength' => 254,
      '#autocomplete' => 'email',
    ];
    $form['phone'] = [
      '#type' => 'tel',
      '#title' => $this->t('Telefon'),
      '#required' => TRUE,
      '#maxlength' => 32,
      '#autocomplete' => 'tel',
    ];
    $form['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Vaše zpráva'),
      '#required' => TRUE,
      '#maxlength' => 10000,
    ];
    $form['interest'] = [
      '#type' => 'select',
      '#title' => $this->t('O co máte zájem'),
      '#options' => [
        'fotovoltaika' => $this->t('Fotovoltaika'),
        'tepelne-cerpadlo' => $this->t('Tepelné čerpadlo'),
        'rekuperace' => $this->t('Rekuperace'),
        'chytra-domacnost' => $this->t('Chytrá domácnost'),
        'studie' => $this->t('Energetická studie'),
        'jine' => $this->t('Jiné'),
      ],
      '#empty_option' => $this->t('- Vyberte možnost -'),
      '#required' => TRUE,
    ];
    $form['consent'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Souhlasím se zpracováním osobních údajů.'),
      '#required' => TRUE,
    ];
    $form['website'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Webová stránka'),
      '#attributes' => [
        'autocomplete' => 'off',
        'tabindex' => '-1',
        'aria-hidden' => 'true',
      ],
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Odeslat zprávu'),
    ];

    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if ($form_state->getValue('website') !== '') {
      $form_state->setErrorByName('website', $this->t('Odeslání se nepodařilo ověřit.'));
    }
    if (!preg_match('/\A[0-9+().\s-]{6,32}\z/', (string) $form_state->getValue('phone'))) {
      $form_state->setErrorByName('phone', $this->t('Zadejte platné telefonní číslo.'));
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $host = getenv('MAIL_HOST') ?: 'mailpit';
    $port = filter_var(getenv('MAIL_PORT') ?: '1025', FILTER_VALIDATE_INT);
    $recipient = getenv('ENERGY_CONTACT_RECIPIENT') ?: 'poptavky@restyl.cz';
    $sender = getenv('ENERGY_MAIL_FROM') ?: 'noreply@restylenergy.local';
    $dsn = getenv('ENERGY_MAILER_DSN') ?: sprintf('smtp://%s:%d', rawurlencode($host), $port);

    if ($port === FALSE || $port < 1 || $port > 65535) {
      throw new \RuntimeException('The local mail transport port is invalid.');
    }

    $values = $form_state->getValues();
    $sender_name = trim($values['first_name'] . ' ' . $values['last_name']);
    $body = implode("\n", [
      'Jméno: ' . $sender_name,
      'E-mail: ' . $values['email'],
      'Telefon: ' . $values['phone'],
      'Zájem: ' . $values['interest'],
      '',
      'Zpráva:',
      $values['message'],
    ]);

    $email = (new Email())
      ->from($sender)
      ->to($recipient)
      ->replyTo($values['email'])
      ->subject('Poptávka z webu Restyl Energy')
      ->text($body);

    try {
      (new Mailer(Transport::fromDsn($dsn)))->send($email);
    }
    catch (TransportExceptionInterface $exception) {
      \Drupal::logger('restylenergy_site')->error('Local contact email delivery failed: @message', [
        '@message' => $exception->getMessage(),
      ]);
      $form_state->setErrorByName('email', $this->t('Zprávu se nepodařilo odeslat. Zkuste to prosím později.'));
      $form_state->setRebuild();
      return;
    }

    \Drupal::messenger()->addStatus($this->t('Děkujeme, vaše zpráva byla úspěšně odeslána.'));
    $form_state->setRedirect('<current>');
  }

}
