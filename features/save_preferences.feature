Feature: Save preferences
  In order to keep the admin app's settings, such as Home's layouts, the same on every device
  As the owner
  I want to save a settings document under a key

  Rules:
    - A key is 1 to 64 characters: a-z, 0-9, dot and hyphen. Any other key is refused.
    - A document is a JSON object of at most 64 KB. A list, a string, a number, or anything larger
      is refused.
    - Saving under a key replaces what was kept there, and records when it was saved.
    - Nothing is kept when the key or the document is refused.

  Scenario: A document is kept under its key
    Given it is 2026-12-15 10:00
    When the owner saves {"widgets": []} under "dashboard.phone"
    Then {"widgets": []} is kept under "dashboard.phone", saved at 2026-12-15 10:00

  Scenario: Saving again replaces the document
    Given the owner saved {"widgets": ["a"]} under "dashboard.phone"
    And it is 2026-12-15 11:30
    When the owner saves {"widgets": ["b"]} under "dashboard.phone"
    Then {"widgets": ["b"]} is kept under "dashboard.phone", saved at 2026-12-15 11:30
    And 1 document is kept

  Scenario: Each key keeps its own document
    Given the owner saved {"widgets": ["a"]} under "dashboard.phone"
    When the owner saves {"widgets": ["b"]} under "dashboard.wide"
    Then {"widgets": ["a"]} is kept under "dashboard.phone"
    And {"widgets": ["b"]} is kept under "dashboard.wide"

  Scenario Outline: A key that is no key is refused
    When the owner saves {} under "<key>"
    Then the key is refused
    And nothing is kept

    Examples:
      | key             |
      |                 |
      | Dashboard.phone |
      | dashboard phone |
      | dashboard_phone |

  Scenario: A key of 64 characters is a key, one of 65 is not
    When the owner saves {} under a key of 65 characters
    Then the key is refused
    When the owner saves {} under a key of 64 characters
    Then 1 document is kept

  Scenario Outline: A document that is no JSON object is refused
    When the owner saves <document> under "dashboard.phone"
    Then the document is refused as no object
    And nothing is kept

    Examples:
      | document |
      | []       |
      | "a"      |
      | 1        |
      | null     |

  Scenario: A document of 64 KB is kept, a larger one is refused
    When the owner saves a document of 65537 bytes under "dashboard.phone"
    Then the document is refused as too large
    And nothing is kept
    When the owner saves a document of 65536 bytes under "dashboard.phone"
    Then 1 document is kept
