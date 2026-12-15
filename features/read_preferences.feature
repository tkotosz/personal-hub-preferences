Feature: Read preferences
  In order to open the admin app with the settings saved on any device
  As the owner
  I want to read the settings document kept under a key

  Rules:
    - The document is read back exactly as it was saved.
    - Before the first save under a key there is nothing to read.

  Scenario: The document is read back as it was saved
    Given the owner saved {"widgets": [], "options": {}} under "dashboard.phone"
    When the owner reads "dashboard.phone"
    Then the owner gets {"widgets": [], "options": {}}

  Scenario: Nothing was saved under the key yet
    Given the owner saved {"widgets": []} under "dashboard.phone"
    When the owner reads "dashboard.wide"
    Then there is nothing to read

  Scenario: Nothing is kept under a key that is no key
    When the owner reads "Dashboard"
    Then the key is refused
