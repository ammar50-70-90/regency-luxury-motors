<?php
/**
 * Booking and Enquiry modals, present on every public page.
 * Opened by any element with data-open="booking" or data-open="enquiry".
 */

declare(strict_types=1);
?>
<div class="modal" id="modal-booking" data-modal="booking" role="dialog" aria-modal="true" aria-labelledby="modal-booking-title" hidden>
    <div class="modal__panel">
        <button type="button" class="icon-btn modal__close" data-close aria-label="<?= e(t('Close')) ?>"><?= icon('close', 22) ?></button>

        <div data-modal-form>
            <p class="label"><?= e(t('By appointment')) ?></p>
            <h2 class="modal__title" id="modal-booking-title"><?= e(t('Reserve an hour with us')) ?></h2>
            <p class="modal__intro"><?= e(t('One party at a time. The car will be warm, the coffee too.')) ?></p>

            <form action="<?= e(url('api/book.php')) ?>" method="post" novalidate data-ajax-form>
                <?= form_guard() ?>
                <fieldset class="choice">
                    <legend><?= e(t('Type of appointment')) ?></legend>
                    <?php foreach (BOOKING_TYPES as $key => $label): ?>
                        <label><input type="radio" name="type" value="<?= e($key) ?>"<?= $key === 'viewing' ? ' checked' : '' ?>><span><?= e(t($label)) ?></span></label>
                    <?php endforeach; ?>
                </fieldset>
                <div class="form-grid">
                    <div class="form-grid__full">
                        <?= field(['name' => 'car', 'label' => 'Car', 'type' => 'select', 'required' => true, 'options' => car_options('Select a car', true)]) ?>
                    </div>
                    <?= field(['name' => 'date', 'label' => 'Date', 'type' => 'date', 'required' => true, 'attrs' => ['min' => date('Y-m-d'), 'max' => date('Y-m-d', strtotime('+6 months'))]]) ?>
                    <?= field(['name' => 'time', 'label' => 'Time', 'type' => 'select', 'required' => true, 'options' => ['' => 'Select an hour'] + array_combine(BOOKING_SLOTS, BOOKING_SLOTS)]) ?>
                    <?= person_fields() ?>
                    <div class="form-grid__full">
                        <?= field(['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea', 'rows' => 2, 'attrs' => ['maxlength' => 600]]) ?>
                    </div>
                </div>
                <p class="form-status" data-form-status role="alert"></p>
                <button type="submit" class="btn btn--primary btn--wide"><?= e(t('Confirm Appointment')) ?></button>
            </form>
        </div>

        <div class="modal__success" data-modal-success hidden tabindex="-1">
            <p class="label"><?= e(t('Appointment requested')) ?></p>
            <h2 class="modal__title" data-success-title></h2>
            <p data-success-text></p>
            <p class="modal__reference"><span class="label"><?= e(t('Reference')) ?></span><strong data-success-reference></strong></p>
            <button type="button" class="btn btn--secondary" data-close><?= e(t('Close')) ?></button>
        </div>
    </div>
</div>

<div class="modal" id="modal-enquiry" data-modal="enquiry" role="dialog" aria-modal="true" aria-labelledby="modal-enquiry-title" hidden>
    <div class="modal__panel">
        <button type="button" class="icon-btn modal__close" data-close aria-label="<?= e(t('Close')) ?>"><?= icon('close', 22) ?></button>

        <div data-modal-form>
            <p class="label"><?= e(t('Enquiry')) ?></p>
            <h2 class="modal__title" id="modal-enquiry-title"><?= e(t('How may we help?')) ?></h2>
            <p class="modal__intro"><?= e(t('A consultant will reply in person, within 24 hours.')) ?></p>

            <form action="<?= e(url('api/enquire.php')) ?>" method="post" novalidate data-ajax-form>
                <?= form_guard() ?>
                <div class="form-grid">
                    <?= field(['name' => 'subject', 'label' => 'Subject', 'type' => 'select', 'required' => true, 'options' => SUBJECTS, 'value' => 'general']) ?>
                    <?= field(['name' => 'car', 'label' => 'Car', 'type' => 'select', 'options' => car_options('No particular car')]) ?>
                    <?= person_fields() ?>
                    <div class="form-grid__full">
                        <?= field(['name' => 'message', 'label' => 'Message', 'type' => 'textarea', 'rows' => 4, 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                    </div>
                </div>
                <p class="form-status" data-form-status role="alert"></p>
                <button type="submit" class="btn btn--primary btn--wide"><?= e(t('Send Enquiry')) ?></button>
            </form>
        </div>

        <div class="modal__success" data-modal-success hidden tabindex="-1">
            <p class="label"><?= e(t('Enquiry received')) ?></p>
            <h2 class="modal__title" data-success-title></h2>
            <p data-success-text></p>
            <button type="button" class="btn btn--secondary" data-close><?= e(t('Close')) ?></button>
        </div>
    </div>
</div>
