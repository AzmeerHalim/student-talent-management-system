function createTalentSysUatForm() {
  const lock = LockService.getScriptLock();
  lock.waitLock(30000);

  try {
    const settings = PropertiesService.getScriptProperties();
    const formId = settings.getProperty('TALENTSYS_UAT_FORM_ID');
    const form = formId
      ? FormApp.openById(formId)
      : FormApp.create('FSKTM Student Talent Management System', false);
    settings.setProperty('TALENTSYS_UAT_FORM_ID', form.getId());

    if (!settings.getProperty('TALENTSYS_UAT_READY')) {
      form.setDescription([
        'Student User Acceptance Testing (UAT)',
        'Complete this questionnaire after trying the student portal. Your responses will help evaluate how well the system supports student tasks and identify improvements for the final-year project.',
        'Taking part is voluntary. Your email address and matric number are used to identify your response. Please leave personal details and passwords out of the written feedback.',
      ].join('\n\n'));
      form.setPublishingSummary(false);
      form.setShowLinkToRespondAgain(false);
      form.setConfirmationMessage('Thank you. Your feedback has been recorded.');

      const completionOptions = ['Completed independently', 'Completed with help', 'Could not complete', 'Did not try'];
      const questions = [
        ['email', 'Email address'],
        ['choice', 'Q1. Do you consent to taking part in this user acceptance test?', ['I voluntarily agree to participate and allow my responses to be used in the final-year project report.']],
        ['matric', 'Q2. What is your matric number?'],
        ['choice', 'Q3. Which device did you use to access the system?', ['Laptop or desktop', 'Phone', 'Tablet']],
        ['choice', 'Q4. Were you able to sign in to the student portal?', completionOptions],
        ['choice', 'Q5. Were you able to find and register for an upcoming activity?', completionOptions],
        ['choice', 'Q6. Were you able to upload a certificate and event photo for a completed activity?', completionOptions],
        ['choice', 'Q7. Were you able to check the review status of your participation?', completionOptions],
        ['scale', 'Q8. How easy was it to find the features you needed?'],
        ['scale', 'Q9. How easy was it to understand your participation status?'],
        ['text', 'Q10. What problems or confusing steps, if any, did you encounter?'],
        ['text', 'Q11. What one change would make the system easier to use?'],
      ];
      const existingTitles = new Set(form.getItems().map(item => item.getTitle()));

      for (const [type, title, options] of questions) {
        if (existingTitles.has(title)) {
          continue;
        }
        switch (type) {
          case 'choice':
            form.addMultipleChoiceItem().setTitle(title).setChoiceValues(options).setRequired(true);
            break;
          case 'email':
            form.addTextItem().setTitle(title)
              .setValidation(FormApp.createTextValidation().requireTextIsEmail().build())
              .setRequired(true);
            break;
          case 'matric':
            form.addTextItem().setTitle(title)
              .setValidation(FormApp.createTextValidation()
                .requireTextMatchesPattern('^[A-Za-z]{2}[0-9]{6}$')
                .setHelpText('Enter your eight-character matric number.').build())
              .setRequired(true);
            break;
          case 'scale':
            form.addScaleItem().setTitle(title).setBounds(1, 5)
              .setLabels('Very difficult', 'Very easy');
            break;
          case 'text':
            form.addParagraphTextItem().setTitle(title);
            break;
        }
      }

      if (!form.getDestinationId()) {
        let sheetId = settings.getProperty('TALENTSYS_UAT_SHEET_ID');
        if (!sheetId) {
          sheetId = SpreadsheetApp.create('FSKTM Student Talent Management System (Responses)').getId();
          settings.setProperty('TALENTSYS_UAT_SHEET_ID', sheetId);
        }
        form.setDestination(FormApp.DestinationType.SPREADSHEET, sheetId);
      }
      settings.setProperty('TALENTSYS_UAT_READY', 'yes');
    }

    const sheet = SpreadsheetApp.openById(form.getDestinationId());
    console.log('Edit Google Form: ' + form.getEditUrl());
    console.log('Google Sheets respons: ' + sheet.getUrl());
  } finally {
    lock.releaseLock();
  }
}
