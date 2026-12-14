---
paths:
    - 'src/Parser/**'
    - 'src/Banking/**'
    - 'src/Cfonb120Reader.php'
    - 'src/Cfonb240Reader.php'
    - 'src/OperationCode.php'
    - 'tests/Parser/**'
    - 'tests/Banking/**'
    - 'tests/fixtures/**'
    - 'tests/Cfonb120ReaderTest.php'
    - 'tests/Cfonb240ReaderTest.php'
    - 'tests/OperationCodeTest.php'
    - 'docs/src/content/docs/reference/**'
    - 'docs/src/data/operation-codes.json'
---

# Common Patterns

- **Adding a field of a record**: add its `RegexParts` in the line parser (the lengths must still add up to 120 or
  240), a constructor argument and getter on the object (optional arguments at the end, for BC), its `toArray()` key,
  a test with a fixture line, then the reference page in `docs/`.
- **Adding a record type**: a `LineXXParser` extending `AbstractCfonb120Parser` / `AbstractCfonb240Parser`
  (`getSupportedCode()`), registered in the reader's default `FileParser`, and its place in the reader's `build()`
  state machine, with the out-of-order errors.
- **Adding a detail qualifier**: a `DetailQualifier` case with its label, and a getter on `SepaInformation` when it
  carries SEPA data.
- **Adding an operation code**: a case and its `DATA` entry in `OperationCode`, then run `render-examples.php` to
  update `operation-codes.json`.
