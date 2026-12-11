@block @block_berufsbildung
Feature: Block Berufsbildung auf dem Dashboard
  Als lernende Person oder Berufsbildner/in
  will ich auf dem Dashboard sehen, was bei mir ansteht
  damit ich nicht erst die Seiten der Berufsbildung absuchen muss

  Background:
    Given the following "users" exist:
      | username | firstname | lastname  |
      | bea      | Bea       | Bildnerin |
      | otto     | Otto      | Ohnerolle |
    And the following "local_berufsbildung > learners" exist:
      | username | firstname | lastname | beruf  | jahrgang        |
      | lea      | Lea       | Lernende | AU_EFZ | ##-1 year##%Y## |
    And the following "local_berufsbildung > blocks" exist:
      | nummer | name          | beruf  | ist_betrieb |
      | S1     | Steuerungsbau | AU_EFZ | 1           |
    And the following "local_berufsbildung > placements" exist:
      | user | block | von          | bis          |
      | lea  | S1    | ##-20 days## | ##+30 days## |
    And the following "local_berufsbildung > assignments" exist:
      | trainer | learner |
      | bea     | lea     |
    And the following "blocks" exist:
      | blockname     | contextlevel | reference | pagetypepattern | defaultregion |
      | berufsbildung | System       | 1         | my-index        | content       |

  Scenario: Lernende sehen ihre Lehre und den laufenden Einsatz
    When I log in as "lea"
    Then I should see "Current placement" in the "My apprenticeship" "block"
    And I should see "Steuerungsbau" in the "My apprenticeship" "block"
    And "My apprentices" "block" should not exist

  Scenario: Berufsbildner/innen sehen ihre Lernenden
    When I log in as "bea"
    Then I should see "1 apprentice" in the "My apprentices" "block"
    And I should see "Nothing due this week." in the "My apprentices" "block"
    And "My apprenticeship" "block" should not exist

  Scenario: Wer weder lernt noch betreut, sieht den Block nicht
    When I log in as "otto"
    Then "My apprentices" "block" should not exist
    And "My apprenticeship" "block" should not exist
    And "Vocational training" "block" should not exist
