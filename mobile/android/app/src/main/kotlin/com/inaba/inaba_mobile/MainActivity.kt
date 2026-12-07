package com.inaba.inaba_mobile

import android.app.Activity
import android.content.ClipData
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import android.os.Bundle
import android.os.CancellationSignal
import android.os.ParcelFileDescriptor
import android.print.PageRange
import android.print.PrintAttributes
import android.print.PrintDocumentAdapter
import android.print.PrintDocumentInfo
import android.print.PrintManager
import android.provider.MediaStore
import android.provider.OpenableColumns
import android.webkit.MimeTypeMap
import androidx.core.content.FileProvider
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.ByteArrayOutputStream
import java.io.File
import java.io.FileInputStream
import java.io.FileOutputStream
import java.io.InputStream

class MainActivity : FlutterActivity() {
    private val CHANNEL = "com.inaba.mobile/platform_channel"

    private var pendingResult: MethodChannel.Result? = null
    private var pendingCameraUri: Uri? = null
    private var pendingCameraFile: File? = null

    companion object {
        private const val REQUEST_PICK_DOCUMENT = 1001
        private const val REQUEST_PICK_IMAGE = 1002
        private const val REQUEST_CAPTURE_CAMERA = 1003
        private const val REQUEST_PICK_VIDEO = 1004
        private const val REQUEST_PICK_AUDIO = 1005
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, CHANNEL).setMethodCallHandler { call, result ->
            when (call.method) {
                "pickDocument" -> {
                    if (pendingResult != null) {
                        result.error("BUSY", "Another operation is in progress", null)
                        return@setMethodCallHandler
                    }
                    pendingResult = result
                    try {
                        val intent = Intent(Intent.ACTION_OPEN_DOCUMENT).apply {
                            addCategory(Intent.CATEGORY_OPENABLE)
                            type = "*/*"
                            putExtra(
                                Intent.EXTRA_MIME_TYPES,
                                arrayOf("application/pdf", "image/jpeg", "image/png", "image/webp")
                            )
                        }
                        startActivityForResult(intent, REQUEST_PICK_DOCUMENT)
                    } catch (e: Exception) {
                        try {
                            val fallbackIntent = Intent(Intent.ACTION_GET_CONTENT).apply {
                                addCategory(Intent.CATEGORY_OPENABLE)
                                type = "*/*"
                                putExtra(
                                    Intent.EXTRA_MIME_TYPES,
                                    arrayOf("application/pdf", "image/jpeg", "image/png", "image/webp")
                                )
                            }
                            startActivityForResult(fallbackIntent, REQUEST_PICK_DOCUMENT)
                        } catch (ex: Exception) {
                            pendingResult = null
                            result.error("INTENT_ERROR", ex.message, null)
                        }
                    }
                }

                "pickImage" -> {
                    if (pendingResult != null) {
                        result.error("BUSY", "Another operation is in progress", null)
                        return@setMethodCallHandler
                    }
                    pendingResult = result
                    try {
                        val intent = Intent(Intent.ACTION_GET_CONTENT).apply {
                            type = "image/*"
                            addCategory(Intent.CATEGORY_OPENABLE)
                        }
                        startActivityForResult(intent, REQUEST_PICK_IMAGE)
                    } catch (e: Exception) {
                        pendingResult = null
                        result.error("INTENT_ERROR", e.message, null)
                    }
                }

                "pickVideo" -> {
                    if (pendingResult != null) {
                        result.error("BUSY", "Another operation is in progress", null)
                        return@setMethodCallHandler
                    }
                    pendingResult = result
                    try {
                        val intent = Intent(Intent.ACTION_GET_CONTENT).apply {
                            type = "video/*"
                            addCategory(Intent.CATEGORY_OPENABLE)
                        }
                        startActivityForResult(intent, REQUEST_PICK_VIDEO)
                    } catch (e: Exception) {
                        pendingResult = null
                        result.error("INTENT_ERROR", e.message, null)
                    }
                }

                "pickAudio" -> {
                    if (pendingResult != null) {
                        result.error("BUSY", "Another operation is in progress", null)
                        return@setMethodCallHandler
                    }
                    pendingResult = result
                    try {
                        val intent = Intent(Intent.ACTION_GET_CONTENT).apply {
                            type = "audio/*"
                            addCategory(Intent.CATEGORY_OPENABLE)
                        }
                        startActivityForResult(intent, REQUEST_PICK_AUDIO)
                    } catch (e: Exception) {
                        pendingResult = null
                        result.error("INTENT_ERROR", e.message, null)
                    }
                }

                "captureCamera" -> {
                    if (pendingResult != null) {
                        result.error("BUSY", "Another operation is in progress", null)
                        return@setMethodCallHandler
                    }
                    try {
                        val storageDir = File(cacheDir, "camera_captures").apply { mkdirs() }
                        val photoFile = File.createTempFile("photo_${System.currentTimeMillis()}_", ".jpg", storageDir)
                        pendingCameraFile = photoFile
                        val photoUri = FileProvider.getUriForFile(
                            this,
                            "$packageName.fileprovider",
                            photoFile
                        )
                        pendingCameraUri = photoUri

                        pendingResult = result
                        val intent = Intent(MediaStore.ACTION_IMAGE_CAPTURE).apply {
                            putExtra(MediaStore.EXTRA_OUTPUT, photoUri)
                            clipData = ClipData.newUri(contentResolver, "photo", photoUri)
                            addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION or Intent.FLAG_GRANT_READ_URI_PERMISSION)
                        }

                        // Grant URI permissions to resolved camera packages
                        val resolvedActivities = packageManager.queryIntentActivities(intent, 0)
                        for (resolveInfo in resolvedActivities) {
                            grantUriPermission(
                                resolveInfo.activityInfo.packageName,
                                photoUri,
                                Intent.FLAG_GRANT_WRITE_URI_PERMISSION or Intent.FLAG_GRANT_READ_URI_PERMISSION
                            )
                        }

                        startActivityForResult(intent, REQUEST_CAPTURE_CAMERA)
                    } catch (e: Exception) {
                        pendingResult = null
                        pendingCameraFile?.delete()
                        pendingCameraFile = null
                        pendingCameraUri = null
                        result.error("CAMERA_ERROR", e.message, null)
                    }
                }

                "openPdf" -> {
                    try {
                        val bytes = call.argument<ByteArray>("bytes")
                        val fileName = call.argument<String>("fileName") ?: "certificate.pdf"
                        if (bytes == null || bytes.isEmpty()) {
                            result.error("INVALID_BYTES", "PDF byte array is empty", null)
                            return@setMethodCallHandler
                        }

                        val dir = File(cacheDir, "certificates").apply { mkdirs() }
                        val file = File(dir, fileName)
                        FileOutputStream(file).use { it.write(bytes) }

                        val uri = FileProvider.getUriForFile(this, "$packageName.fileprovider", file)
                        val intent = Intent(Intent.ACTION_VIEW).apply {
                            setDataAndType(uri, "application/pdf")
                            addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                        }
                        startActivity(Intent.createChooser(intent, "Open Certificate"))
                        result.success(true)
                    } catch (e: Exception) {
                        result.error("OPEN_PDF_ERROR", e.message, null)
                    }
                }

                "printPdf" -> {
                    try {
                        val bytes = call.argument<ByteArray>("bytes")
                        val jobName = call.argument<String>("jobName") ?: "INABA_Certificate"
                        if (bytes == null || bytes.isEmpty()) {
                            result.error("INVALID_BYTES", "PDF byte array is empty", null)
                            return@setMethodCallHandler
                        }

                        val dir = File(cacheDir, "certificates").apply { mkdirs() }
                        val file = File(dir, "$jobName.pdf")
                        FileOutputStream(file).use { it.write(bytes) }

                        val printManager = getSystemService(Context.PRINT_SERVICE) as? PrintManager
                        if (printManager != null) {
                            val adapter = object : PrintDocumentAdapter() {
                                override fun onLayout(
                                    oldAttributes: PrintAttributes?,
                                    newAttributes: PrintAttributes?,
                                    cancellationSignal: CancellationSignal?,
                                    callback: LayoutResultCallback?,
                                    extras: Bundle?
                                ) {
                                    if (cancellationSignal?.isCanceled == true) {
                                        callback?.onLayoutCancelled()
                                        return
                                    }
                                    val info = PrintDocumentInfo.Builder("$jobName.pdf")
                                        .setContentType(PrintDocumentInfo.CONTENT_TYPE_DOCUMENT)
                                        .setPageCount(PrintDocumentInfo.PAGE_COUNT_UNKNOWN)
                                        .build()
                                    callback?.onLayoutFinished(info, newAttributes != oldAttributes)
                                }

                                override fun onWrite(
                                    pages: Array<out PageRange>?,
                                    destination: ParcelFileDescriptor?,
                                    cancellationSignal: CancellationSignal?,
                                    callback: WriteResultCallback?
                                ) {
                                    var input: FileInputStream? = null
                                    var output: FileOutputStream? = null
                                    try {
                                        if (cancellationSignal?.isCanceled == true) {
                                            callback?.onWriteCancelled()
                                            return
                                        }
                                        val pfd = destination
                                        if (pfd == null) {
                                            callback?.onWriteFailed("Destination descriptor is null")
                                            return
                                        }
                                        input = FileInputStream(file)
                                        output = FileOutputStream(pfd.fileDescriptor)
                                        val buf = ByteArray(8192)
                                        var bytesRead: Int
                                        while (input.read(buf).also { bytesRead = it } >= 0) {
                                            if (cancellationSignal?.isCanceled == true) {
                                                callback?.onWriteCancelled()
                                                return
                                            }
                                            output.write(buf, 0, bytesRead)
                                        }
                                        output.flush()
                                        callback?.onWriteFinished(arrayOf(PageRange.ALL_PAGES))
                                    } catch (e: Exception) {
                                        callback?.onWriteFailed(e.message)
                                    } finally {
                                        try { input?.close() } catch (_: Exception) {}
                                        try { output?.close() } catch (_: Exception) {}
                                    }
                                }
                            }
                            printManager.print(jobName, adapter, PrintAttributes.Builder().build())
                            result.success(true)
                        } else {
                            // Fallback to open intent
                            val uri = FileProvider.getUriForFile(this, "$packageName.fileprovider", file)
                            val intent = Intent(Intent.ACTION_VIEW).apply {
                                setDataAndType(uri, "application/pdf")
                                addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION)
                                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
                            }
                            startActivity(Intent.createChooser(intent, "Print Certificate"))
                            result.success(true)
                        }
                    } catch (e: Exception) {
                        result.error("PRINT_PDF_ERROR", e.message, null)
                    }
                }

                else -> result.notImplemented()
            }
        }
    }

    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        super.onActivityResult(requestCode, resultCode, data)

        val activeResult = pendingResult
        pendingResult = null

        if (activeResult == null) return

        if (resultCode != Activity.RESULT_OK) {
            // Cancelled by user
            activeResult.success(null)
            pendingCameraFile?.delete()
            pendingCameraFile = null
            pendingCameraUri = null
            return
        }

        when (requestCode) {
            REQUEST_PICK_DOCUMENT, REQUEST_PICK_IMAGE, REQUEST_PICK_VIDEO, REQUEST_PICK_AUDIO -> {
                val uri = data?.data
                if (uri == null) {
                    activeResult.success(null)
                    return
                }
                try {
                    val fileData = extractDataFromUri(uri)
                    activeResult.success(fileData)
                } catch (e: Exception) {
                    activeResult.error("READ_ERROR", e.message, null)
                }
            }

            REQUEST_CAPTURE_CAMERA -> {
                val file = pendingCameraFile
                var rawBytes: ByteArray? = null
                val fileName = file?.name ?: "photo_${System.currentTimeMillis()}.jpg"

                if (file != null && file.exists() && file.length() > 0) {
                    try {
                        rawBytes = file.readBytes()
                    } catch (_: Exception) {}
                }

                if (rawBytes == null || rawBytes.isEmpty()) {
                    val uri = data?.data
                    if (uri != null) {
                        try {
                            rawBytes = contentResolver.openInputStream(uri)?.use { it.readBytes() }
                        } catch (_: Exception) {}
                    }
                }

                if (rawBytes == null || rawBytes.isEmpty()) {
                    val bmp = data?.extras?.get("data") as? Bitmap
                    if (bmp != null) {
                        val stream = ByteArrayOutputStream()
                        bmp.compress(Bitmap.CompressFormat.JPEG, 90, stream)
                        rawBytes = stream.toByteArray()
                    }
                }

                file?.delete()
                pendingCameraFile = null
                pendingCameraUri = null

                if (rawBytes != null && rawBytes.isNotEmpty()) {
                    try {
                        val compressedBytes = compressImageBytesIfNeeded(rawBytes, 2 * 1024 * 1024)
                        val map = mapOf(
                            "fileName" to fileName,
                            "mimeType" to "image/jpeg",
                            "fileSize" to compressedBytes.size,
                            "bytes" to compressedBytes
                        )
                        activeResult.success(map)
                    } catch (e: Exception) {
                        activeResult.error("COMPRESS_ERROR", e.message, null)
                    }
                } else {
                    activeResult.success(null)
                }
            }
        }
    }

    private fun extractDataFromUri(uri: Uri): Map<String, Any> {
        var displayName = "file_${System.currentTimeMillis()}"
        var size: Long = -1

        contentResolver.query(uri, null, null, null, null)?.use { cursor ->
            val nameIndex = cursor.getColumnIndex(OpenableColumns.DISPLAY_NAME)
            val sizeIndex = cursor.getColumnIndex(OpenableColumns.SIZE)
            if (cursor.moveToFirst()) {
                if (nameIndex != -1) {
                    val name = cursor.getString(nameIndex)
                    if (!name.isNullOrEmpty()) {
                        displayName = name
                    }
                }
                if (sizeIndex != -1) {
                    size = cursor.getLong(sizeIndex)
                }
            }
        }

        var mimeType = contentResolver.getType(uri)
        if (mimeType.isNullOrEmpty()) {
            val ext = MimeTypeMap.getFileExtensionFromUrl(displayName)
            if (!ext.isNullOrEmpty()) {
                mimeType = MimeTypeMap.getSingleton().getMimeTypeFromExtension(ext.lowercase())
            }
        }
        if (mimeType.isNullOrEmpty()) {
            mimeType = if (displayName.endsWith(".pdf", ignoreCase = true)) {
                "application/pdf"
            } else {
                "application/octet-stream"
            }
        }

        val inputStream: InputStream? = contentResolver.openInputStream(uri)
        var bytes = inputStream?.use { it.readBytes() } ?: ByteArray(0)

        // Compress image if larger than 2 MB
        if (mimeType.startsWith("image/") && bytes.size > 2 * 1024 * 1024) {
            bytes = compressImageBytesIfNeeded(bytes, 2 * 1024 * 1024)
        }

        val finalSize = bytes.size

        return mapOf(
            "fileName" to displayName,
            "mimeType" to mimeType,
            "fileSize" to finalSize,
            "bytes" to bytes
        )
    }

    private fun compressImageBytesIfNeeded(rawBytes: ByteArray, maxBytes: Int = 2 * 1024 * 1024): ByteArray {
        if (rawBytes.size <= maxBytes) return rawBytes
        try {
            val options = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            BitmapFactory.decodeByteArray(rawBytes, 0, rawBytes.size, options)
            var sampleSize = 1
            val maxDim = 1920
            while (options.outWidth / sampleSize > maxDim || options.outHeight / sampleSize > maxDim) {
                sampleSize *= 2
            }
            val decodeOptions = BitmapFactory.Options().apply { inSampleSize = sampleSize }
            val bitmap = BitmapFactory.decodeByteArray(rawBytes, 0, rawBytes.size, decodeOptions) ?: return rawBytes
            var quality = 85
            var stream = ByteArrayOutputStream()
            bitmap.compress(Bitmap.CompressFormat.JPEG, quality, stream)
            while (stream.size() > maxBytes && quality > 40) {
                quality -= 15
                stream = ByteArrayOutputStream()
                bitmap.compress(Bitmap.CompressFormat.JPEG, quality, stream)
            }
            return stream.toByteArray()
        } catch (_: Exception) {
            return rawBytes
        }
    }
}
