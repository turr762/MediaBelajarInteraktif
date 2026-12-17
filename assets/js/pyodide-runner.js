(function (global) {
  'use strict';

  var PYODIDE_INDEX = 'https://cdn.jsdelivr.net/pyodide/v0.27.2/full/';
  var pyodideInstance = null;
  var loadPromise = null;

  function loadScript(src) {
    return new Promise(function (resolve, reject) {
      var existing = document.querySelector('script[data-pyodide-loader="true"]');
      if (existing) {
        if (typeof global.loadPyodide === 'function') {
          resolve();
        } else {
          existing.addEventListener('load', resolve);
          existing.addEventListener('error', reject);
        }
        return;
      }
      var script = document.createElement('script');
      script.src = src;
      script.async = true;
      script.dataset.pyodideLoader = 'true';
      script.onload = resolve;
      script.onerror = function () {
        reject(new Error('Gagal mengunduh runtime Pyodide dari CDN. Periksa koneksi internet Anda.'));
      };
      document.head.appendChild(script);
    });
  }

  async function ensureReady(onStatus) {
    if (pyodideInstance) return pyodideInstance;
    if (loadPromise) return loadPromise;

    loadPromise = (async function () {
      if (typeof onStatus === 'function') onStatus('loading', 'Mengunduh Pyodide...');
      await loadScript(PYODIDE_INDEX + 'pyodide.js');
      if (typeof onStatus === 'function') onStatus('loading', 'Menyiapkan Python 3...');
      pyodideInstance = await global.loadPyodide({ indexURL: PYODIDE_INDEX });
      if (typeof onStatus === 'function') onStatus('ready', 'Pyodide Siap (Python 3)');
      return pyodideInstance;
    })().catch(function (err) {
      loadPromise = null;
      if (typeof onStatus === 'function') onStatus('error', 'Pyodide Gagal Dimuat');
      throw err;
    });

    return loadPromise;
  }

  async function runCode(studentCode, tests, onStatus) {
    var py = await ensureReady(onStatus);
    py.globals.set('_kr_student_code', String(studentCode || ''));
    py.globals.set('_kr_tests_json', JSON.stringify(tests || []));

    var runnerScript = [
      'import sys, io, json, traceback',
      '_kr_buf = io.StringIO()',
      '_kr_old_stdout = sys.stdout',
      '_kr_ns = {"__name__": "__main__", "_student_code": _kr_student_code}',
      '_kr_result = {"ok": True, "stdout": "", "error": "", "tests": []}',
      'try:',
      '    sys.stdout = _kr_buf',
      '    _kr_compiled = compile(_kr_student_code, "latihan.py", "exec")',
      '    exec(_kr_compiled, _kr_ns)',
      '    _kr_result["stdout"] = _kr_buf.getvalue()',
      '    _kr_ns["_stdout"] = _kr_result["stdout"]',
      '    for _t in json.loads(_kr_tests_json):',
      '        _label = _t.get("label", "Uji")',
      '        _tcode = _t.get("code", "")',
      '        try:',
      '            exec(compile(_tcode, "<test>", "exec"), _kr_ns)',
      '            _kr_result["tests"].append({"label": _label, "passed": True, "detail": ""})',
      '        except Exception as _te:',
      '            _kr_result["tests"].append({"label": _label, "passed": False, "detail": type(_te).__name__ + ": " + str(_te)})',
      'except Exception:',
      '    _kr_result["ok"] = False',
      '    _kr_result["stdout"] = _kr_buf.getvalue()',
      '    _kr_result["error"] = traceback.format_exc()',
      'finally:',
      '    sys.stdout = _kr_old_stdout',
      'json.dumps(_kr_result)'
    ].join('\n');

    var rawJson = await py.runPythonAsync(runnerScript);
    return JSON.parse(rawJson);
  }

  global.PyodideRunner = {
    ensureReady: ensureReady,
    runCode: runCode
  };
})(window);
