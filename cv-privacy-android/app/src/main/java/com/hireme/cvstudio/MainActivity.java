package com.hireme.cvstudio;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.util.Base64;
import android.webkit.*;
import android.widget.Toast;
import java.io.OutputStream;

public class MainActivity extends Activity {
    private WebView web;
    private ValueCallback<Uri[]> chooser;
    private byte[] pending;
    @Override public void onCreate(Bundle state) {
        super.onCreate(state);
        web = new WebView(this);
        web.setOnApplyWindowInsetsListener((view, insets) -> {
            if (android.os.Build.VERSION.SDK_INT >= 30) {
                android.graphics.Insets bars = insets.getInsets(android.view.WindowInsets.Type.systemBars());
                view.setPadding(bars.left, bars.top, bars.right, bars.bottom);
            } else view.setPadding(insets.getSystemWindowInsetLeft(),insets.getSystemWindowInsetTop(),insets.getSystemWindowInsetRight(),insets.getSystemWindowInsetBottom());
            return insets;
        });
        setContentView(web);
        web.getSettings().setJavaScriptEnabled(true);
        web.getSettings().setAllowFileAccess(true);
        web.getSettings().setAllowFileAccessFromFileURLs(false);
        web.getSettings().setAllowUniversalAccessFromFileURLs(false);
        web.getSettings().setAllowContentAccess(true);
        web.addJavascriptInterface(new ImageSaver(), "HireMeAndroid");
        web.setWebViewClient(new WebViewClient() {
            @Override public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) { return true; }
            @Override public WebResourceResponse shouldInterceptRequest(WebView view, WebResourceRequest request) {
                String url = request.getUrl().toString();
                if (url.startsWith("file:///android_asset/") || url.startsWith("blob:") || url.startsWith("data:")) return null;
                return new WebResourceResponse("text/plain", "utf-8", new java.io.ByteArrayInputStream(new byte[0]));
            }
        });
        web.setWebChromeClient(new WebChromeClient() {
            @Override public boolean onShowFileChooser(WebView view, ValueCallback<Uri[]> callback, FileChooserParams params) {
                if (chooser != null) chooser.onReceiveValue(null);
                chooser = callback;
                Intent intent = new Intent(Intent.ACTION_OPEN_DOCUMENT).setType("image/*").addCategory(Intent.CATEGORY_OPENABLE);
                intent.putExtra(Intent.EXTRA_MIME_TYPES, new String[]{"image/jpeg", "image/png", "image/webp"});
                startActivityForResult(intent, 1); return true;
            }
            @Override public boolean onJsConfirm(WebView view, String url, String message, JsResult result) {
                new AlertDialog.Builder(MainActivity.this).setMessage(message).setPositiveButton("Oui", (d,w)->result.confirm()).setNegativeButton("Annuler", (d,w)->result.cancel()).setOnCancelListener(d->result.cancel()).show(); return true;
            }
        });
        web.loadUrl("file:///android_asset/index.html");
    }
    private final class ImageSaver {
        @JavascriptInterface public void saveImage(String base64, String name) {
            if (base64 == null || base64.length() > 70000000) { runOnUiThread(()->toast("Image trop volumineuse.")); return; }
            try {
                byte[] data = Base64.decode(base64, Base64.DEFAULT);
                if (data.length<8 || data[0]!=(byte)137 || data[1]!=80 || data[2]!=78 || data[3]!=71) return;
                runOnUiThread(()-> {
                    if (pending != null) { toast("Un enregistrement est déjà en cours."); return; }
                    pending = data;
                    Intent intent = new Intent(Intent.ACTION_CREATE_DOCUMENT).setType("image/png").addCategory(Intent.CATEGORY_OPENABLE);
                    intent.putExtra(Intent.EXTRA_TITLE, name.replaceAll("[^a-zA-Z0-9._-]", "_"));
                    startActivityForResult(intent,2);
                });
            } catch (Exception e) { runOnUiThread(()->toast("Impossible de préparer l’image.")); }
        }
    }
    @Override protected void onActivityResult(int request, int result, Intent data) {
        super.onActivityResult(request,result,data);
        if(request==1 && chooser!=null) { chooser.onReceiveValue(result==RESULT_OK && data!=null && data.getData()!=null ? new Uri[]{data.getData()} : null); chooser=null; }
        if(request==2) {
            byte[] image = pending; pending=null;
            if(result==RESULT_OK && data!=null && data.getData()!=null && image!=null) {
                Uri uri=data.getData();
                new Thread(()-> { try(OutputStream output=getContentResolver().openOutputStream(uri)) {
                    if(output==null) throw new Exception(); output.write(image);
                    runOnUiThread(()->toast("Image enregistrée."));
                } catch(Exception e) { runOnUiThread(()->toast("Échec de l’enregistrement.")); } }).start();
            }
        }
    }
    private void toast(String text) { Toast.makeText(this,text,Toast.LENGTH_LONG).show(); }
    @Override public void onBackPressed() {
        new AlertDialog.Builder(this).setMessage("Quitter ? Les modifications non téléchargées seront perdues.").setPositiveButton("Quitter",(d,w)->finish()).setNegativeButton("Continuer",null).show();
    }
    @Override protected void onDestroy() { if(chooser!=null) chooser.onReceiveValue(null); web.removeJavascriptInterface("HireMeAndroid"); web.destroy(); super.onDestroy(); }
}
